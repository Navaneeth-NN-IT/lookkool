<?php
session_start();
require_once 'connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$currentBalance = 0.00;
$userName = 'User';
$transactions = [];

try {
    $stmt = $pdo->prepare("SELECT u.NAME as user_name, w.balance FROM users u LEFT JOIN wallets w ON u.ID = w.user_id WHERE u.ID = ?");
    $stmt->execute([$userId]);
    $walletData = $stmt->fetch();

    if (!$walletData) { throw new Exception("User not found."); }

    if ($walletData['balance'] === null) {
        $pdo->prepare("INSERT INTO wallets (user_id) VALUES (?)")->execute([$userId]);
    } else {
        $currentBalance = $walletData['balance'];
    }
    $userName = $walletData['user_name'];

    $stmt = $pdo->prepare("SELECT wt.* FROM wallet_transactions wt JOIN wallets w ON wt.wallet_id = w.wallet_id WHERE w.user_id = ? ORDER BY wt.created_at DESC LIMIT 30");
    $stmt->execute([$userId]);
    $transactions = $stmt->fetchAll();

} catch (Exception $e) {
    die("Error: Could not load wallet data. " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Lookkool Wallet - <?= htmlspecialchars($userName) ?></title>
    <link rel="stylesheet" href="wallet_style.css">
    <style>
        /* This contains additional styles needed for the new features */
        .transaction-item{cursor:pointer;}.autocomplete-suggestions{position:absolute;background:white;border:1px solid var(--border-color);border-top:none;box-shadow:var(--shadow-sm);z-index:99;max-height:150px;overflow-y:auto;width:100%;box-sizing:border-box;}.autocomplete-suggestion{padding:10px;cursor:pointer;}.autocomplete-suggestion:hover{background-color:var(--background-main);}.autocomplete-suggestion strong{font-weight:600;}.modal-details-grid{text-align:left;}.modal-details-grid h2{margin-bottom:20px;}.modal-details-grid .detail-row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border-color);}.modal-details-grid .detail-row:last-child{border-bottom:none;}.modal-details-grid .detail-label{color:var(--text-medium);}.modal-details-grid .detail-value{font-weight:600;word-break:break-all;text-align:right;}.modal-details-grid .detail-value.coupon-code{font-family:monospace;font-size:1.1rem;color:var(--primary-deep-purple);background:var(--background-main);padding:5px 10px;border-radius:6px;}.status-badge{font-weight:600;padding:4px 10px;border-radius:20px;font-size:0.9rem;}.status-badge.available{background-color:#e8f5e9;color:var(--success);}.status-badge.redeemed{background-color:#fdeaea;color:var(--error);}
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<main class="wallet-container">
    <div class="wallet-header"><h1>My Lookkool Wallet</h1><p>Your central hub for Lookkool Cash, rewards, and gifts.</p></div>
    <div class="balance-card"><p>Available Lookkool Cash</p><div class="balance-amount" id="balanceAmount">₹<?= number_format($currentBalance, 2); ?></div></div>
    <div class="wallet-grid">
        <div class="wallet-main-actions">
            <div class="wallet-tabs"><div class="tab-link active" data-tab="add-money">Add Money</div><div class="tab-link" data-tab="buy-gift">Buy a Gift</div><div class="tab-link" data-tab="send-money">Send Cash</div></div>
            <div class="tab-content active" id="add-money"><h3>Add Money to Wallet</h3><form id="addMoneyForm" action="razorpay_wallet_checkout.php" method="POST"><div class="form-group"><label for="add-amount">Amount (₹)</label><div class="input-icon"><span>₹</span><input type="number" id="add-amount" name="amount" placeholder="500" required min="100"></div></div><button type="submit" class="btn-wallet">Proceed to Secure Payment</button></form></div>
            <div class="tab-content" id="buy-gift"><h3>Purchase a Gift Coupon</h3><form id="buyGiftCouponForm"><div class="form-group"><label for="gift-amount">Coupon Value (₹)</label><div class="input-icon"><span>₹</span><input type="number" id="gift-amount" name="amount" placeholder="1000" required min="50"></div></div><p style="font-size:0.9rem;color:var(--text-light);text-align:center;">A unique gift code will be generated for you to share.</p><button type="submit" class="btn-wallet">Purchase with Wallet Balance</button></form></div>
            <div class="tab-content" id="send-money">
                 <h3>Send Lookkool Cash to a Friend</h3>
                 <form id="sendMoneyForm">
                    <div class="form-group" style="position:relative;"><label for="recipient-identifier">Recipient's Email</label><input type="email" id="recipient-identifier" name="recipient_identifier" placeholder="Start typing a registered user's email..." required autocomplete="off"><div class="autocomplete-suggestions" id="user-suggestions"></div></div>
                    <div class="form-group"><label for="send-amount">Amount (₹)</label><div class="input-icon"><span>₹</span><input type="number" id="send-amount" name="amount" placeholder="250" required min="10"></div></div>
                    <div class="form-group"><label for="transfer-password">Your Account Password</label><input type="password" id="transfer-password" name="password" placeholder="Enter your password to confirm" required></div>
                    <button type="submit" class="btn-wallet">Send Securely</button>
                </form>
            </div>
        </div>
        <div class="wallet-sidebar">
            <div class="redeem-card"><h3>Have a Gift Coupon?</h3><form id="redeemCouponForm"><div class="form-group"><input type="text" id="gift_code" name="gift_code" placeholder="Enter your code here" required></div><button type="submit" class="btn-wallet-outline">Redeem</button></form></div>
            <div class="transaction-history"><h3>Recent Activity</h3><div id="transactionList">
                <?php if (empty($transactions)): ?><div class="no-transactions">No transactions yet.</div><?php else: foreach ($transactions as $tx): ?>
                <div class="transaction-item" data-transaction-id="<?= $tx['transaction_id'] ?>"><div class="transaction-details"><strong><?= htmlspecialchars(ucwords(str_replace('_', ' ', $tx['source']))) ?></strong><small><?= date('M d, Y', strtotime($tx['created_at'])) ?></small></div><div class="transaction-amount <?= strtolower($tx['transaction_type']) ?>"><?= ($tx['transaction_type'] == 'CREDIT' ? '+' : '−') . '₹' . number_format($tx['amount'], 2) ?></div></div>
                <?php endforeach; endif; ?>
            </div></div>
        </div>
    </div>
</main>

<div id="responseModal" class="modal"><div class="modal-content"><div id="modalIcon"></div><h2 id="modalTitle"></h2><p id="modalMessage"></p><button id="modalClose" class="btn-wallet">Close</button></div></div>
<div id="transactionDetailsModal" class="modal"><div class="modal-content" id="transactionDetailsContent"></div></div>
<div id="confirmRedeemModal" class="modal"><div class="modal-content"><div id="modalIcon" class="success">&#10003;</div><h2>Confirm Redemption</h2><p id="confirmRedeemMessage"></p><div style="display:flex;gap:10px;justify-content:center;"><button id="cancelRedeem" class="btn-wallet-outline" style="width:auto;padding:12px 30px;">Cancel</button><button id="finalRedeem" class="btn-wallet" style="width:auto;padding:12px 30px;">Confirm & Redeem</button></div></div></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function() {
    let activeRedeemCode = null;
    $('.tab-link').on('click', function() { let tabId = $(this).data('tab'); $('.tab-link, .tab-content').removeClass('active'); $(this).add('#' + tabId).addClass('active'); });

    $('#sendMoneyForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this); const button = form.find('button[type="submit"]'); button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Sending...');
        $.ajax({
            type: 'POST', url: 'wallet_actions.php',
            data: { action: 'send_money', recipient_email: $('#recipient-identifier').val(), amount: $('#send-amount').val(), password: $('#transfer-password').val() },
            dataType: 'json',
            success: function(response) {
                if (response.success) { showModal('success', 'Money Sent!', response.message); updateWalletUI(response.newBalance); form[0].reset(); } 
                else { showModal('error', 'Transfer Failed', response.message); }
            },
            error: function() { showModal('error', 'Error', 'Server connection failed.'); },
            complete: function() { button.prop('disabled', false).text('Send Securely'); }
        });
    });

    $('#buyGiftCouponForm').on('submit',function(e){e.preventDefault();const form=$(this);const button=form.find('button[type="submit"]');button.prop('disabled',true).html('<span class="spinner-border spinner-border-sm"></span> Purchasing...');$.ajax({type:'POST',url:'wallet_actions.php',data:{action:'buy_gift_coupon',amount:$('#gift-amount').val()},dataType:'json',success:function(response){if(response.success){showModal('success','Gift Coupon Purchased!',`Your unique code is:<br><strong style="font-size:1.2rem;background:#f0f0f0;padding:5px 10px;border-radius:5px;display:inline-block;margin-top:10px;">${response.giftCode}</strong><br>Share this code with your friend to use.`);updateWalletUI(response.newBalance);form[0].reset();}else{showModal('error','Purchase Failed',response.message);}},error:function(){showModal('error','Error','An unexpected server error occurred.');},complete:function(){button.prop('disabled',false).text('Purchase with Wallet Balance');}});});
    $('#redeemCouponForm').on('submit',function(e){e.preventDefault();const code=$('#gift_code').val();activeRedeemCode=code;$.ajax({type:'POST',url:'wallet_actions.php',data:{action:'validate_coupon',gift_code:code},dataType:'json',success:function(response){if(response.success){$('#confirmRedeemMessage').html(`You are about to redeem a coupon worth <strong>₹${response.amount.toFixed(2)}</strong>. Are you sure?`);$('#confirmRedeemModal').css('display','flex');}else{showModal('error','Invalid Coupon',response.message);}},error:function(){showModal('error','Error','Could not connect to the server.');}});});
    $('#finalRedeem').on('click',function(){const button=$(this);button.prop('disabled',true).html('<span class="spinner-border spinner-border-sm"></span>');$('#confirmRedeemModal').fadeOut();$.ajax({type:'POST',url:'wallet_actions.php',data:{action:'redeem_coupon',gift_code:activeRedeemCode},dataType:'json',success:function(response){if(response.success){showModal('success','Success!',response.message);updateWalletUI(response.newBalance);$('#redeemCouponForm')[0].reset();}else{showModal('error','Redeem Failed',response.message);}},error:function(){showModal('error','Error','Could not process redemption.');},complete:function(){button.prop('disabled',false).text('Confirm & Redeem');}});});
    $('#cancelRedeem').on('click',()=>$('#confirmRedeemModal').fadeOut());
    $('#transactionList').on('click','.transaction-item',function(){const transactionId=$(this).data('transaction-id');$.ajax({type:'POST',url:'wallet_actions.php',data:{action:'get_transaction_details',transaction_id:transactionId},dataType:'json',success:function(response){if(response.success){$('#transactionDetailsContent').html(response.html);$('#transactionDetailsModal').css('display','flex');}else{showModal('error','Error','Could not fetch transaction details.');}},error:function(){showModal('error','Error','Server connection failed.');}});});
    $('#recipient-identifier').on('keyup',function(){const query=$(this).val();const suggestionsBox=$('#user-suggestions');if(query.length<3){suggestionsBox.hide().empty();return}$.ajax({type:'POST',url:'wallet_actions.php',data:{action:'search_users',query:query},dataType:'json',success:function(users){suggestionsBox.empty();if(users.length>0){users.forEach(user=>{suggestionsBox.append(`<div class="autocomplete-suggestion" data-email="${user.email}">${user.name} (<strong>${user.email}</strong>)</div>`);});suggestionsBox.show();}else{suggestionsBox.hide();}}});});
    $(document).on('click','.autocomplete-suggestion',function(){$('#recipient-identifier').val($(this).data('email'));$('#user-suggestions').hide().empty();});
    $(document).on('click',function(e){if(!$(e.target).closest('.form-group').length){$('#user-suggestions').hide().empty();}});
    function showModal(type,title,message){$('#modalIcon').removeClass('success error').addClass(type).html(type==='success'?'&#10003;':'&#10007;');$('#modalTitle').text(title);$('#modalMessage').html(message);$('.modal').not('#transactionDetailsModal, #confirmRedeemModal').css('display','flex');}
    $('#modalClose').on('click',()=>$('.modal').fadeOut());$(document).on('click','#modalDetailsClose',()=>$('#transactionDetailsModal').fadeOut());
    function updateWalletUI(newBalance){$('#balanceAmount').fadeOut(200,function(){$(this).text('₹'+parseFloat(newBalance).toFixed(2)).fadeIn(200);});$('#transactionList').load(location.href+' #transactionList > *');}
});
</script>

</body>
</html>