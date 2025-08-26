<?php
session_start();
header('Content-Type: application/json');

// --- Required Files ---
require_once 'connection.php';
require_once 'config.php';
require_once 'email_service.php'; // The separate email service

// --- Default response structure ---
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- Security Check: User Authentication ---
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    $response['message'] = 'User not authenticated. Please log in.';
    echo json_encode($response);
    exit();
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';


// --- Main Action Handler ---
try {
    switch ($action) {
        
        // --- ACTION: Transfer funds from one user to another ---
        case 'send_money':
            // 1. Input Validation
            $recipientEmail = filter_input(INPUT_POST, 'recipient_email', FILTER_VALIDATE_EMAIL);
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            $password = $_POST['password'] ?? '';
            if (!$recipientEmail || !$amount || $amount < 10 || empty($password)) { throw new Exception("All fields are required. Minimum transfer is ₹10."); }

            // 2. Password Verification
            $stmt = $pdo->prepare("SELECT PASSWORD FROM users WHERE ID = ?");
            $stmt->execute([$userId]);
            $hashedPassword = $stmt->fetchColumn();
            if (!$hashedPassword || !password_verify($password, $hashedPassword)) {
                throw new Exception("Incorrect password. Transfer failed for security reasons.");
            }

            // 3. Database Transaction Start
            $pdo->beginTransaction();

            // 4. Calculate TRUE Balance from Ledger
            $walletInfoStmt = $pdo->prepare("SELECT wallet_id FROM wallets WHERE user_id = ? FOR UPDATE"); // Lock wallet row
            $walletInfoStmt->execute([$userId]);
            $walletId = $walletInfoStmt->fetchColumn();
            if (!$walletId) { throw new Exception("Wallet not found."); }
            
            $trueBalanceStmt = $pdo->prepare(
                "SELECT COALESCE(SUM(CASE WHEN transaction_type = 'CREDIT' THEN amount ELSE -amount END), 0) as true_balance
                 FROM wallet_transactions WHERE wallet_id = ? AND status = 'COMPLETED'"
            );
            $trueBalanceStmt->execute([$walletId]);
            $true_balance = (float)$trueBalanceStmt->fetchColumn();

            // 5. Verify against TRUE Balance
            if ($true_balance < $amount) {
                throw new Exception("Insufficient funds. Your actual balance is lower than the requested transfer amount.");
            }

            // 6. Get Sender & Recipient Details
            $stmt = $pdo->prepare("SELECT NAME, EMAIL FROM users WHERE ID = ?"); $stmt->execute([$userId]); $senderInfo = $stmt->fetch();
            $stmt = $pdo->prepare("SELECT ID, NAME, EMAIL FROM users WHERE EMAIL = ?"); $stmt->execute([$recipientEmail]); $recipientInfo = $stmt->fetch();
            if (!$recipientInfo) { throw new Exception("Recipient user not found."); }
            if ($recipientInfo['ID'] == $userId) { throw new Exception("You cannot send money to yourself."); }
            
            $recipientWallet = getOrCreateWallet($pdo, $recipientInfo['ID']);
            
            // 7. Perform the Transfer Operations
            $stmt = $pdo->prepare("INSERT INTO user_transfers (sender_user_id, recipient_user_id, amount, status) VALUES (?, ?, ?, 'COMPLETED')");
            $stmt->execute([$userId, $recipientInfo['ID'], $amount]);
            $transferId = $pdo->lastInsertId();

            // Debit Sender based on true balance
            $senderNewBalance = $true_balance - $amount;
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE wallet_id = ?"); $stmt->execute([$senderNewBalance, $walletId]);
            $stmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, transfer_id, transaction_type, amount, balance_after_transaction, source, description) VALUES (?, ?, 'DEBIT', ?, ?, 'TRANSFER_OUT', ?)");
            $stmt->execute([$walletId, $transferId, $amount, $senderNewBalance, "Sent to {$recipientInfo['NAME']}"]);
            
            // Credit Recipient
            $recipientNewBalance = (float)$recipientWallet['balance'] + $amount;
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE wallet_id = ?"); $stmt->execute([$recipientNewBalance, $recipientWallet['wallet_id']]);
            $stmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, transfer_id, transaction_type, amount, balance_after_transaction, source, description) VALUES (?, ?, 'CREDIT', ?, ?, 'TRANSFER_IN', ?)");
            $stmt->execute([$recipientWallet['wallet_id'], $transferId, $amount, $recipientNewBalance, "Received from {$senderInfo['NAME']}"]);
            
            // 8. Commit Transaction
            $pdo->commit();

            // 9. Send Email Notifications (after successful commit)
            $senderSubject = "Transfer Confirmation: You sent ₹" . number_format($amount, 2);
            $senderBody = buildSenderEmailBody($senderInfo['NAME'], $recipientInfo['NAME'], $amount, $senderNewBalance, $transferId);
            sendEmail($senderInfo['EMAIL'], $senderSubject, $senderBody);

            $receiverSubject = "You've Received Money: ₹" . number_format($amount, 2);
            $receiverBody = buildReceiverEmailBody($senderInfo['NAME'], $recipientInfo['NAME'], $amount, $recipientNewBalance, $transferId);
            sendEmail($recipientInfo['EMAIL'], $receiverSubject, $receiverBody);

            // 10. Send Success Response
            $response = ['success' => true, 'message' => "Successfully sent ₹" . number_format($amount, 2) . ".", 'newBalance' => $senderNewBalance];
            break;

        // --- ACTION: Purchase a gift coupon for sharing ---
        case 'buy_gift_coupon':
            $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
            if (!$amount || $amount < 50) { throw new Exception("Coupon value must be at least ₹50."); }
            
            $pdo->beginTransaction();

            // Security: Calculate and Verify TRUE Balance
            $walletInfoStmt = $pdo->prepare("SELECT wallet_id FROM wallets WHERE user_id = ? FOR UPDATE");
            $walletInfoStmt->execute([$userId]);
            $walletId = $walletInfoStmt->fetchColumn();
            if (!$walletId) { throw new Exception("Wallet not found."); }
            
            $trueBalanceStmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN transaction_type = 'CREDIT' THEN amount ELSE -amount END), 0) as true_balance FROM wallet_transactions WHERE wallet_id = ? AND status = 'COMPLETED'");
            $trueBalanceStmt->execute([$walletId]);
            $true_balance = (float)$trueBalanceStmt->fetchColumn();

            if ($true_balance < $amount) {
                throw new Exception("Insufficient funds to purchase this gift coupon.");
            }
            
            // If check passes, proceed with purchase
            $giftCode = 'LKGC-' . strtoupper(bin2hex(random_bytes(6)));
            $stmt = $pdo->prepare("INSERT INTO gift_coupons (sender_user_id, amount, code, expiry_date) VALUES (?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 180 DAY))");
            $stmt->execute([$userId, $amount, $giftCode]);
            $giftCouponId = $pdo->lastInsertId();

            $newBalance = $true_balance - $amount;
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE wallet_id = ?");
            $stmt->execute([$newBalance, $walletId]);

            $stmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, gift_coupon_id, transaction_type, amount, balance_after_transaction, source, description) VALUES (?, ?, 'DEBIT', ?, ?, 'GIFT_COUPON_PURCHASE', ?)");
            $stmt->execute([$walletId, $giftCouponId, $amount, $newBalance, "Purchased gift coupon {$giftCode}"]);

            $pdo->commit();
            $response = ['success' => true, 'giftCode' => $giftCode, 'newBalance' => $newBalance];
            break;

        // --- ACTION: Securely validate a coupon before redeeming ---
        case 'validate_coupon':
            $giftCode = trim($_POST['gift_code']);
            $stmt = $pdo->prepare("SELECT * FROM gift_coupons WHERE code = ?");
            $stmt->execute([$giftCode]);
            $coupon = $stmt->fetch();

            if (!$coupon) { throw new Exception("This coupon code does not exist."); }
            if ($coupon['is_redeemed']) { throw new Exception("This coupon has already been redeemed."); }
            if ($coupon['expiry_date'] && strtotime($coupon['expiry_date']) < time()) { throw new Exception("This coupon has expired."); }
            if ($coupon['sender_user_id'] == $userId) { throw new Exception("You cannot redeem a gift coupon you purchased yourself."); }

            $response = ['success' => true, 'amount' => (float)$coupon['amount']];
            break;

        // --- ACTION: Finalize the coupon redemption ---
        case 'redeem_coupon':
            $giftCode = trim($_POST['gift_code']);
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM gift_coupons WHERE code = ? FOR UPDATE"); // Lock row
            $stmt->execute([$giftCode]);
            $coupon = $stmt->fetch();

            // Re-validate for maximum security inside the transaction
            if (!$coupon || $coupon['is_redeemed'] || ($coupon['expiry_date'] && strtotime($coupon['expiry_date']) < time()) || $coupon['sender_user_id'] == $userId) {
                throw new Exception("This coupon is no longer valid for redemption.");
            }

            $receiverWallet = getOrCreateWallet($pdo, $userId);
            
            $stmt = $pdo->prepare("UPDATE gift_coupons SET is_redeemed = 1, redeemed_by_user_id = ?, redeemed_at = NOW() WHERE gift_coupon_id = ?");
            $stmt->execute([$userId, $coupon['gift_coupon_id']]);
            
            $newBalance = (float)$receiverWallet['balance'] + (float)$coupon['amount'];
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE wallet_id = ?");
            $stmt->execute([$newBalance, $receiverWallet['wallet_id']]);

            $stmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_id, gift_coupon_id, transaction_type, amount, balance_after_transaction, source, description) VALUES (?, ?, 'CREDIT', ?, ?, 'GIFT_COUPON_REDEEM', ?)");
            $stmt->execute([$receiverWallet['wallet_id'], $coupon['gift_coupon_id'], $coupon['amount'], $newBalance, "Redeemed gift coupon #{$giftCode}"]);

            $pdo->commit();
            $response = ['success' => true, 'message' => "Success! ₹" . number_format($coupon['amount'], 2) . " has been added.", "newBalance" => $newBalance];
            break;

        // --- ACTION: Search for users to auto-suggest ---
        case 'search_users':
            $query = $_POST['query'] ?? '';
            if (strlen($query) < 3) { echo json_encode([]); exit(); }
            $stmt = $pdo->prepare("SELECT NAME, EMAIL FROM users WHERE (EMAIL LIKE ? OR NAME LIKE ?) AND ID != ? LIMIT 5");
            $stmt->execute(["%{$query}%", "%{$query}%", $userId]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($users);
            exit();

        // --- ACTION: Fetch detailed information for a single transaction ---
        case 'get_transaction_details':
            $transactionId = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);
            if (!$transactionId) { throw new Exception("Invalid Transaction ID."); }

            $stmt = $pdo->prepare("SELECT wt.* FROM wallet_transactions wt JOIN wallets w ON wt.wallet_id = w.wallet_id WHERE w.user_id = ? AND wt.transaction_id = ?");
            $stmt->execute([$userId, $transactionId]);
            $tx = $stmt->fetch();
            if (!$tx) { throw new Exception("Transaction not found."); }
            
            $html = buildTransactionDetailsHtml($pdo, $tx);
            $response = ['success' => true, 'html' => $html];
            break;

        default:
            throw new Exception("Invalid action specified.");
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    $response['message'] = $e->getMessage();
}

echo json_encode($response);


// --- Helper Function Definitions ---

/**
 * Gets or creates a wallet for a given user ID.
 */
function getOrCreateWallet($pdo, $targetUserId) {
    $stmt = $pdo->prepare("SELECT wallet_id, balance FROM wallets WHERE user_id = ?");
    $stmt->execute([$targetUserId]);
    $wallet = $stmt->fetch();
    if (!$wallet) {
        $stmt_create = $pdo->prepare("INSERT INTO wallets (user_id) VALUES (?)");
        $stmt_create->execute([$targetUserId]);
        return ['wallet_id' => $pdo->lastInsertId(), 'balance' => 0.00];
    }
    return $wallet;
}

/**
 * Builds the HTML for the transaction details modal.
 */
function buildTransactionDetailsHtml($pdo, $tx) {
    $html = '<div class="modal-details-grid"><h2 id="modalTitle">Transaction Details</h2>';
    $html .= '<div class="detail-row"><span class="detail-label">Transaction ID</span><span class="detail-value">' . $tx['transaction_id'] . '</span></div>';
    $html .= '<div class="detail-row"><span class="detail-label">Date & Time</span><span class="detail-value">' . date('M d, Y, h:i A', strtotime($tx['created_at'])) . '</span></div>';
    $html .= '<div class="detail-row"><span class="detail-label">Type</span><span class="detail-value">' . ($tx['transaction_type'] == 'CREDIT' ? 'Credit' : 'Debit') . '</span></div>';
    $html .= '<div class="detail-row"><span class="detail-label">Amount</span><span class="detail-value" style="color: ' . ($tx['transaction_type'] == 'CREDIT' ? 'var(--success)' : 'var(--error)') . ';">' . ($tx['transaction_type'] == 'CREDIT' ? '+' : '−') . ' ₹' . number_format($tx['amount'], 2) . '</span></div>';
    $html .= '<div class="detail-row"><span class="detail-label">Description</span><span class="detail-value">' . htmlspecialchars($tx['description']) . '</span></div>';
    $html .= '<div class="detail-row"><span class="detail-label">Balance After</span><span class="detail-value">₹' . number_format($tx['balance_after_transaction'], 2) . '</span></div>';
    
    // Add specific details based on transaction source
    if ($tx['gift_coupon_id']) {
        $stmt = $pdo->prepare("SELECT gc.*, u.NAME as redeemed_name, u.EMAIL as redeemed_email FROM gift_coupons gc LEFT JOIN users u ON gc.redeemed_by_user_id = u.ID WHERE gc.gift_coupon_id = ?");
        $stmt->execute([$tx['gift_coupon_id']]);
        $coupon = $stmt->fetch();
        if ($coupon) {
            $status = $coupon['is_redeemed'] ? '<span class="status-badge redeemed">Redeemed</span>' : '<span class="status-badge available">Available</span>';
            $html .= '<hr style="border:0; border-top:1px solid var(--border-color); margin: 10px 0;"><h4>Gift Coupon Details</h4>';
            $html .= '<div class="detail-row"><span class="detail-label">Coupon Code</span><span class="detail-value coupon-code">' . htmlspecialchars($coupon['code']) . '</span></div>';
            $html .= '<div class="detail-row"><span class="detail-label">Status</span><span class="detail-value">' . $status . '</span></div>';
            if ($coupon['is_redeemed']) {
                $html .= '<div class="detail-row"><span class="detail-label">Redeemed By</span><span class="detail-value">' . htmlspecialchars($coupon['redeemed_name']) . ' (' . htmlspecialchars($coupon['redeemed_email']) . ')</span></div>';
                $html .= '<div class="detail-row"><span class="detail-label">Redeemed On</span><span class="detail-value">' . date('M d, Y', strtotime($coupon['redeemed_at'])) . '</span></div>';
            }
        }
    } else if ($tx['transfer_id']) {
        $stmt = $pdo->prepare("SELECT ut.*, s.NAME as sender_name, s.EMAIL as sender_email, r.NAME as recipient_name, r.EMAIL as recipient_email FROM user_transfers ut JOIN users s ON ut.sender_user_id = s.ID JOIN users r ON ut.recipient_user_id = r.ID WHERE ut.transfer_id = ?");
        $stmt->execute([$tx['transfer_id']]);
        $transfer = $stmt->fetch();
        if ($transfer) {
             $html .= '<hr style="border:0; border-top:1px solid var(--border-color); margin: 10px 0;"><h4>Transfer Details</h4>';
             $html .= '<div class="detail-row"><span class="detail-label">From</span><span class="detail-value">' . htmlspecialchars($transfer['sender_name']) . '</span></div>';
             $html .= '<div class="detail-row"><span class="detail-label">To</span><span class="detail-value">' . htmlspecialchars($transfer['recipient_name']) . '</span></div>';
        }
    }
    
    $html .= '</div><button id="modalDetailsClose" class="btn-wallet" style="margin-top: 20px;">Close</button>';
    return $html;
}
?>