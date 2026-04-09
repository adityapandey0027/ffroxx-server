<?php
namespace App\Models;

use CodeIgniter\Model;
use App\Libraries\RedisCache;



class Wallet extends Model
{
    protected ?RedisCache $redisCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
        date_default_timezone_set('Asia/Kolkata');

        // Initialize Redis cache
        try {
            $this->redisCache = new RedisCache();
        } catch (\Exception $e) {
            log_message('warning', 'RedisCache not available: ' . $e->getMessage());
            $this->redisCache = null;
        }
    }

    /**
     * Set the database connection from controller
     * Used to ensure all models use the same db connection within a transaction
     *
     * @param \CodeIgniter\Database\BaseConnection $db
     * @return void
     */
    public function setDb($db)
    {
        $this->db = $db;
    }

    /**
     * @Desc Get Balance
     */
    public function get_balance($cust_code, $admin_id = null)
    {
        $conditions = array('cust_code' => $cust_code);

        if ($admin_id !== null) {
            $conditions['admin_id'] = $admin_id;
        }

        $query = $this->db->table('wallet')
            ->select('amount')
            ->where($conditions)
            ->get();

        $result = $query->getRowArray();
        return !empty($result) ? $result['amount'] : 0;
    }

    /**
     * @Desc Get Balance with Redis caching (30 second TTL)
     * Use this for read-only balance checks. For transactional operations,
     * use get_balance() to get fresh data from DB.
     */
    public function get_balance_cached($cust_code, $admin_id = null)
    {
        // Try to get from cache first
        if ($this->redisCache !== null) {
            $cached = $this->redisCache->getWalletBalance($cust_code, $admin_id);
            if ($cached !== null) {
                return $cached;
            }
        }

        // Cache miss - get from database
        $balance = $this->get_balance($cust_code, $admin_id);

        // Store in cache
        if ($this->redisCache !== null) {
            $this->redisCache->setWalletBalance($cust_code, (float)$balance, $admin_id);
        }

        return $balance;
    }

    /**
     * Invalidate wallet cache for a customer
     * Called after any balance modification
     */
    public function invalidate_cache($cust_code, $admin_id = null)
    {
        if ($this->redisCache !== null) {
            $this->redisCache->invalidateWallet($cust_code, $admin_id);
        }
    }

    /**
     * @Desc: Add Balance to Wallet with row locking
     * Uses SELECT FOR UPDATE to prevent race conditions
     */
    public function add_balance($cust_code, $amount, $admin_id = null)
    {
        // Lock the row for update to prevent race conditions
        $sql = "SELECT * FROM wallet WHERE cust_code = ?";
        $params = [$cust_code];

        if ($admin_id !== null) {
            $sql .= " AND admin_id = ?";
            $params[] = $admin_id;
        }

        $sql .= " FOR UPDATE";
        $this->db->query($sql, $params);

        $conditions = array('cust_code' => $cust_code);
        if ($admin_id !== null) {
            $conditions['admin_id'] = $admin_id;
        }

        $builder = $this->db->table('wallet');
        $query = $builder
            ->select('amount')
            ->where($conditions)
            ->get();

        if ($query->getNumRows() === 1) {
            $result = $query->getRowArray();
            $set = array(
                'amount' => floatval($amount) + floatval($result['amount'])
            );

            $builder->where($conditions)->update($set);
            $affectedRows = $this->db->affectedRows();

            // Invalidate cache after balance update
            $this->invalidate_cache($cust_code, $admin_id);

            return $affectedRows;
        } else {
            $insert_data = array(
                'cust_code' => $cust_code,
                'amount' => $amount
            );

            if ($admin_id !== null) {
                $insert_data['admin_id'] = $admin_id;
            }

            $builder->insert($insert_data);
            $affectedRows = $this->db->affectedRows();

            // Invalidate cache after insert
            $this->invalidate_cache($cust_code, $admin_id);

            return $affectedRows;
        }
    }

    /**
     * @Desc: Check if balance is sufficient including overdraft buffer
     * Allows overdraft up to specified buffer amount (default 10 SMS)
     *
     * @param string $cust_code Customer code
     * @param float $amount Amount to check
     * @param int $admin_id Admin ID for multi-tenant isolation
     * @param float $sms_cost Cost per SMS for buffer calculation
     * @param int $buffer_sms_count Number of SMS buffer (default: 10)
     * @return bool True if sufficient (including buffer), false if exceeded
     */
    public function check_balance_with_buffer($cust_code, $amount, $admin_id, $sms_cost, $buffer_sms_count = 10)
    {
        // Get current balance with row locking
        $sql = "SELECT * FROM wallet WHERE cust_code = ?";
        $params = [$cust_code];

        if ($admin_id !== null) {
            $sql .= " AND admin_id = ?";
            $params[] = $admin_id;
        }

        $sql .= " FOR UPDATE";
        $this->db->query($sql, $params);

        $conditions = array('cust_code' => $cust_code);
        if ($admin_id !== null) {
            $conditions['admin_id'] = $admin_id;
        }

        $balance = $this->db->table('wallet')
            ->select('amount')
            ->where($conditions)
            ->get()
            ->getRowArray();

        if (!$balance) {
            return false; // No wallet found
        }

        $current_balance = (float)$balance['amount'];
        $buffer_amount = $sms_cost * $buffer_sms_count;

        // Allow overdraft up to buffer amount
        // Can go negative to -(buffer_amount), but not beyond
        return ($current_balance + $buffer_amount) >= $amount;
    }

    /**
     * @Desc: Deduct Balance from Wallet with row locking
     * Uses SELECT FOR UPDATE to prevent race conditions
     */
    public function deduct_balance($cust_code, $amount, $admin_id = null)
    {
        // Lock the row for update to prevent race conditions
        $sql = "SELECT * FROM wallet WHERE cust_code = ?";
        $params = [$cust_code];

        if ($admin_id !== null) {
            $sql .= " AND admin_id = ?";
            $params[] = $admin_id;
        }

        $sql .= " FOR UPDATE";
        $this->db->query($sql, $params);

        ## Get available balance
        $current_balance = $this->get_balance($cust_code, $admin_id);
        $status = FALSE;

        if (intval($amount) <= intval($current_balance)) {
            $updated_balance = floatval($current_balance) - floatval($amount);
            $conditions = array('cust_code' => $cust_code);
            if ($admin_id !== null) {
                $conditions['admin_id'] = $admin_id;
            }
            $set = array('amount' => $updated_balance);

            $this->db->table('wallet')->where($conditions)->update($set);
            $status = $this->db->affectedRows() > 0;

            // Invalidate cache after balance update
            if ($status) {
                $this->invalidate_cache($cust_code, $admin_id);
            }
        }
        return $status;
    }

    /**
     * @Desc: Insert Wallet Transaction Record with correct balance calculation
     * Uses database transaction with row locking to prevent race conditions
     */
    public function add_transaction($data)
    {
        if (empty($data['cust_code']) || empty($data['type'])) {
            return;
        }

        // Use admin_id from data if provided, otherwise determine from source_type
        $admin_id = $data['admin_id'] ?? NULL;
        if ($admin_id === NULL && isset($data['source_type']) && $data['source_type'] === 'a') {
            $admin_id = authUserId();
        }

        // START DATABASE TRANSACTION with automatic locking
        $this->db->transStart();

        try {
            // Lock the wallet row first to prevent concurrent modifications
            $sql = "SELECT * FROM wallet WHERE cust_code = ?";
            $params = [$data['cust_code']];

            if ($admin_id !== null) {
                $sql .= " AND admin_id = ?";
                $params[] = $admin_id;
            }
            $sql .= " FOR UPDATE";
            $this->db->query($sql, $params);

            // Get PREVIOUS balance from the last transaction record with row locking
            // This locks both wallet (above) and wallet_trans rows
            $previous_balance = $this->get_last_transaction_balance($data['cust_code'], $admin_id, true);

            // Calculate new balance based on transaction type
            if ($data['type'] == 'CR') {
                $current_balance = $previous_balance + floatval($data['amount']);
            } else {
                $current_balance = $previous_balance - floatval($data['amount']);
            }

            $txn_data = array(
                'cust_code' => $data['cust_code'],
                'trans_code' => !empty($data['trans_code']) ? $data['trans_code'] : get_transaction_code(),
                'amount' => !empty($data['amount']) ? $data['amount'] : 0,
                'prev_amount' => $previous_balance,
                'current_amount' => $current_balance,
                'purpose' => !empty($data['purpose']) ? $data['purpose'] : NULL,
                'type' => $data['type'],
                'txn_reference' => !empty($data['txn_reference']) ? $data['txn_reference'] : NULL,
                'source_type' => !empty($data['source_type']) ? $data['source_type'] : 'w',
                'admin_id' => $admin_id,
                'created_on' => date('Y-m-d H:i:s')
            );

            $this->db->table('wallet_trans')->insert($txn_data);

            // Sync wallet table to match latest transaction balance
            $this->sync_wallet_balance($data['cust_code'], $current_balance, $admin_id);

            // COMMIT TRANSACTION
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                // Transaction failed
                return false;
            }

            // Invalidate cache after successful transaction
            $this->invalidate_cache($data['cust_code'], $admin_id);

            return $this->db->insertID();

        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Wallet transaction failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @Desc: Get the balance from the last transaction record
     * Returns 0 if no transactions exist (opening balance)
     *
     * @param string $cust_code Customer code
     * @param int|null $admin_id Admin ID for multi-tenant isolation
     * @param bool $forUpdate If true, locks the row with FOR UPDATE
     * @return float Last transaction balance or 0
     */
    private function get_last_transaction_balance($cust_code, $admin_id, $forUpdate = false)
    {
        if ($forUpdate) {
            // Use raw SQL with FOR UPDATE to lock the row
            $sql = "SELECT current_amount FROM wallet_trans
                    WHERE cust_code = ?";
            $params = [$cust_code];

            if ($admin_id !== null) {
                $sql .= " AND admin_id = ?";
                $params[] = $admin_id;
            }

            $sql .= " ORDER BY id DESC LIMIT 1 FOR UPDATE";
            $result = $this->db->query($sql, $params)->getRowArray();

            return !empty($result) ? floatval($result['current_amount']) : 0;
        }

        // Non-locking query for normal operation
        $conditions = ['cust_code' => $cust_code];
        if ($admin_id !== null) {
            $conditions['admin_id'] = $admin_id;
        }

        $last_txn = $this->db->table('wallet_trans')
            ->select('current_amount')
            ->where($conditions)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return !empty($last_txn) ? floatval($last_txn['current_amount']) : 0;
    }

    /**
     * @Desc: Sync wallet table with latest transaction balance
     */
    private function sync_wallet_balance($cust_code, $balance, $admin_id = null)
    {
        $conditions = ['cust_code' => $cust_code];
        if ($admin_id !== null) {
            $conditions['admin_id'] = $admin_id;
        }

        $exists = $this->db->table('wallet')
            ->where($conditions)
            ->countAllResults();

        if ($exists > 0) {
            $this->db->table('wallet')
                ->where($conditions)
                ->update(['amount' => $balance]);
        } else {
            $insert_data = ['cust_code' => $cust_code, 'amount' => $balance];
            if ($admin_id !== null) {
                $insert_data['admin_id'] = $admin_id;
            }
            $this->db->table('wallet')->insert($insert_data);
        }
    }
}