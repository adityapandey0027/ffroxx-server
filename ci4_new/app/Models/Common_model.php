<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Libraries\RedisCache;

class Common_model extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        // Ensure DB connection is available
        $this->db = \Config\Database::connect();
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
     * Insert or update record.
     * If $data contains 'id' -> performs update using $where (or fallback to id) and returns affectedRows()
     * Else -> insert and returns insertId()
     */
    public function add(array $data, string $table_name, $where = '')
    {

        $builder = $this->db->table($table_name);

        // Update case when 'id' present in $data
        if (isset($data['id'])) {
            $id = $data['id'];
            unset($data['id']);

            // If caller didn't pass explicit $where, fallback to id
            if (empty($where)) {
                $where = ['id' => $id];
            }

            $builder->where($where)->update($data);
            return $this->db->affectedRows();
        }

        // Insert case
        $builder->insert($data);
        return $this->db->insertID();
    }

    /**
     * Get total count of rows (returns row object with total_count field)
     */
    public function get_count(string $table_name)
    {
        $query = $this->db->table($table_name)->selectCount('id', 'total_count')->get();
        return $query->getRow();
    }

    /**
     * Get single row by id
     */
    public function get_data_by_id(string $table_name, $id)
    {
        $query = $this->db->table($table_name)->select('*')->where('id', $id)->get();
        return $query->getRow();
    }

    /**
     * Generate code (keeps same logic as original)
     */
    public function get_code(string $string, $count)
    {
        $str = $string . date('is');
        $code = str_pad($count->total_count, 6, "0", STR_PAD_LEFT);
        return $str . $code;
    }

    /**
     * Delete rows matching $where
     */
    public function delete_row(string $table, $where)
    {
        $this->db->table($table)->where($where)->delete();
    }

    /**
     * Insert batch and return insertID or affectedRows as fallback.
     * Note: insertID after insertBatch isn't reliable across drivers; returning affectedRows is usually more useful.
     */
    public function add_batch(string $table_name, array $data)
    {
        $builder = $this->db->table($table_name);
        $builder->insertBatch($data);

        $insertId = $this->db->insertID();
        if ($insertId) {
            return $insertId;
        }

        // fallback: return number of rows inserted
        return $this->db->affectedRows();
    }

    /**
     * Get settings (single row)
     *
     * @param int $admin_id
     */
    public function getSettings($admin_id)
    {
        $query = $this->db->table('settings')
            ->select('*')
            ->where(['admin_id' => $admin_id])
            ->get();

        return $query->getRow();
    }

    /**
     * Get settings with Redis caching
     * Use this for read-only settings lookups in API controllers
     *
     * @param int $admin_id
     * @return object|null
     */
    public function getSettingsCached($admin_id)
    {
        try {
            $redisCache = new RedisCache();
            $cached = $redisCache->getSettings($admin_id);
            if ($cached !== null) {
                return $cached;
            }
        } catch (\Exception $e) {
            log_message('warning', 'RedisCache not available for settings: ' . $e->getMessage());
        }

        // Cache miss - get from database
        $settings = $this->getSettings($admin_id);

        // Store in cache
        if ($settings !== null) {
            try {
                $redisCache = new RedisCache();
                $redisCache->setSettings($settings, $admin_id);
            } catch (\Exception $e) {
                // Ignore cache errors
            }
        }

        return $settings;
    }

    /**
     * Create admin settings
     *
     * @param int $admin_id
     * @return void
     */
    public function createAdminSettings($admin_id)
    {
        $this->db->table('settings')->insert([
            'admin_id' => $admin_id,
            'logo' => 'Screenshot_20230428-181518_Google.jpg',
            'app_name' => 'FF Bets',
            'email' => 'admin@gmail.com',
            'whatsapp_number' => '9876543210',
            'mobile_number' => '9876543210',
            'min_deposit_amount' => 100,
            'min_withdraw_amount' => 500,
            'rules' => '',
            'rules_page_url' => 'http://ffsuccessone.com/rule-regulation/',
            'share_msg' => 'Hi, join FF SUCCESS ONE PLAY and Earn Money by just playing. Easy & fast!.Download the app at http://ffsuccessone.com',
            'game_off' => 1,
            'game_off_reason' => null,
            'game_off_image' => null,
            'withdraw_req_instruction' => '',
            'withdraw_req_start' => '10:00:00',
            'withdraw_req_end' => '21:00:00',
            'game_version' => '1.0.0',
            'App_Download_link' => '',
            'qr_code' => null,
            'gpay_number' => null,
            'phonepe_number' => null
        ]);
    }

    /**
     * Update all rows in a table with $data (no where)
     */
    public function updateAll(string $table_name, array $data)
    {
        $this->db->table($table_name)->update($data);
        return $this->db->affectedRows();
    }
}
