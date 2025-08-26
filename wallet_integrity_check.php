<?php
// This script should be protected and only run by an administrator.

require 'connection.php';

echo "<pre>";
echo "Starting Wallet Integrity Check...\n\n";

try {
    // Get all wallets from the database
    $wallets = $pdo->query("SELECT * FROM wallets")->fetchAll(PDO::FETCH_ASSOC);
    $discrepancies = 0;

    foreach ($wallets as $wallet) {
        $wallet_id = $wallet['wallet_id'];
        $stored_balance = (float)$wallet['balance'];

        // Calculate the TRUE balance from the immutable ledger
        $stmt = $pdo->prepare(
            "SELECT 
                COALESCE(SUM(CASE WHEN transaction_type = 'CREDIT' THEN amount ELSE 0 END), 0) as total_credits,
                COALESCE(SUM(CASE WHEN transaction_type = 'DEBIT' THEN amount ELSE 0 END), 0) as total_debits
             FROM wallet_transactions 
             WHERE wallet_id = :wallet_id AND status = 'COMPLETED'" // Only count completed transactions
        );
        $stmt->execute([':wallet_id' => $wallet_id]);
        $ledger = $stmt->fetch();

        $calculated_balance = (float)$ledger['total_credits'] - (float)$ledger['total_debits'];

        // Compare and report any differences
        if (abs($stored_balance - $calculated_balance) > 0.01) { // Use a small tolerance for float comparison
            echo "!!! DISCREPANCY FOUND !!!\n";
            echo "User ID: " . $wallet['user_id'] . "\n";
            echo "Wallet ID: " . $wallet_id . "\n";
            echo "  - Stored Balance in `wallets` table: " . number_format($stored_balance, 2) . "\n";
            echo "  - Calculated True Balance from ledger: " . number_format($calculated_balance, 2) . "\n";
            echo "  - Difference: " . number_format($stored_balance - $calculated_balance, 2) . "\n\n";
            $discrepancies++;
            // In a real application, you would send an email alert to the admin here.
        }
    }

    if ($discrepancies > 0) {
        echo "---------------------------------\n";
        echo "Check Complete. Found " . $discrepancies . " wallet(s) with balance mismatches.\n";
    } else {
        echo "---------------------------------\n";
        echo "Check Complete. All wallet balances are consistent with their transaction ledgers. System is healthy.\n";
    }

} catch (Exception $e) {
    echo "An error occurred during the check: " . $e->getMessage();
}

echo "</pre>";
?>