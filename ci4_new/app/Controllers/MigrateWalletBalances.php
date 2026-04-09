<?php
namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Migration script to fix wallet_trans prev_amount and current_amount
 *
 * Usage (CLI): php spark migrate:walletbalances
 * Usage (URL): /migrate-wallet-balances (with authentication check)
 */
class MigrateWalletBalances extends Controller
{
    public function index()
    {
        // Authentication check - remove if running via CLI only
        if (!is_cli()) {
            // Add your authentication logic here
            return redirect()->to('/');
        }

        $db = \Config\Database::connect();
        $startTime = microtime(true);

        echo "Starting wallet balance migration...\n";

        // Get all unique customers with transactions
        $customers = $db->table('wallet_trans')
            ->select('DISTINCT cust_code, admin_id')
            ->get()
            ->getResultArray();

        $totalCustomers = count($customers);
        $processedCustomers = 0;
        $totalTransactions = 0;
        $errors = [];

        foreach ($customers as $customer) {
            $cust_code = $customer['cust_code'];
            $admin_id = $customer['admin_id'];

            echo "Processing {$cust_code} (admin: {$admin_id})...\n";

            try {
                // Get all transactions for this customer in chronological order
                $transactions = $db->table('wallet_trans')
                    ->where('cust_code', $cust_code)
                    ->where('admin_id', $admin_id)
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                $runningBalance = 0;
                $txnCount = 0;

                $db->transStart();

                foreach ($transactions as $txn) {
                    // Calculate correct balances
                    $prevAmount = $runningBalance;

                    if ($txn['type'] == 'CR') {
                        $runningBalance += floatval($txn['amount']);
                    } else {
                        $runningBalance -= floatval($txn['amount']);
                    }

                    $currentAmount = $runningBalance;

                    // Update if values differ
                    if (floatval($txn['prev_amount']) != $prevAmount ||
                        floatval($txn['current_amount']) != $currentAmount) {

                        $db->table('wallet_trans')
                            ->where('id', $txn['id'])
                            ->update([
                                'prev_amount' => $prevAmount,
                                'current_amount' => $currentAmount
                            ]);
                    }

                    $txnCount++;
                }

                // Sync wallet table with final balance
                $db->table('wallet')
                    ->where('cust_code', $cust_code)
                    ->where('admin_id', $admin_id)
                    ->update(['amount' => $runningBalance]);

                $db->transComplete();

                if ($db->transStatus() === false) {
                    $errors[] = "Transaction failed for {$cust_code}";
                    echo "  ERROR: Transaction failed\n";
                } else {
                    $totalTransactions += $txnCount;
                    $processedCustomers++;
                    echo "  Updated {$txnCount} transactions, final balance: {$runningBalance}\n";
                }

            } catch (\Exception $e) {
                $errors[] = "Exception for {$cust_code}: " . $e->getMessage();
                echo "  ERROR: " . $e->getMessage() . "\n";
            }
        }

        $duration = round(microtime(true) - $startTime, 2);

        echo "\n";
        echo "===========================================\n";
        echo "Migration Complete!\n";
        echo "===========================================\n";
        echo "Customers processed: {$processedCustomers}/{$totalCustomers}\n";
        echo "Total transactions updated: {$totalTransactions}\n";
        echo "Duration: {$duration}s\n";

        if (!empty($errors)) {
            echo "\nErrors encountered:\n";
            foreach ($errors as $error) {
                echo "  - {$error}\n";
            }
        }

        echo "===========================================\n";
    }
}
