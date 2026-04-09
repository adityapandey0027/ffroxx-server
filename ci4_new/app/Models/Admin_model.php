<?php
namespace App\Models;

use CodeIgniter\Model;

class Admin_model extends Model
{
    protected $table = 'tbl_admin_login';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'user_code','username','full_name','client_id','email','mobile','password',
        'image','user_type','role_id','is_active','is_deleted','created_by','created_on','updated_by','updated_on'
    ];

    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function getAllUsers()
    {
        return $this->db->table('tbl_admin_login')
        
        ->select('tbl_admin_login.*, tbl_role.role_name')
        ->join('tbl_role', 'tbl_role.role_id = tbl_admin_login.role_id', 'left')
        ->where('tbl_admin_login.is_deleted', '0')
        ->orderBy('tbl_admin_login.id', 'DESC')
        ->get()
        ->getResultArray();
    }

    /**
     * Generate Client ID like CID0001, CID0002 ...
     * Robust: tries builder->select, then SHOW TABLE STATUS, then SELECT MAX(id)
     * @param int $increment optional increment offset (for collision handling)
     * @return string
     */
    public function generateClientId($increment = 0)
    {
        $table = $this->table ?: 'tbl_admin_login';
        $lastId = 0;

        // 1) Preferred: use query builder to get last id
        try {
            $row = $this->db->table($table)
                ->select('id')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($row && isset($row['id'])) {
                $lastId = (int) $row['id'];
            } else {
                $lastId = 0;
            }
        } catch (\Throwable $e) {
            $lastId = 0;
        }

        // 2) Fallback: SHOW TABLE STATUS to get auto_increment (if available)
        if ($lastId === 0) {
            try {
                $query = $this->db->query("SHOW TABLE STATUS LIKE '{$table}'");
                $res = $query->getRowArray();
                if ($res && isset($res['Auto_increment'])) {
                    $lastId = max(0, (int)$res['Auto_increment'] - 1);
                }
            } catch (\Throwable $e) {
                // ignore and continue to next fallback
            }
        }

        // 3) Final fallback: SELECT MAX(id)
        if ($lastId === 0) {
            try {
                $q = $this->db->query("SELECT MAX(id) AS maxid FROM `{$table}`");
                $r = $q->getRowArray();
                if ($r && isset($r['maxid'])) {
                    $lastId = (int)$r['maxid'];
                }
            } catch (\Throwable $e) {
                $lastId = 0;
            }
        }

        $next = $lastId + 1 + (int)$increment;
        return 'CID' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate a unique client_id (CID...) by checking DB for collisions.
     * Tries up to $maxAttempts (default 10). Returns the generated CID (may be last tried if attempts exhausted).
     *
     * @param int $maxAttempts
     * @return string
     */
    public function generateUniqueClientId($maxAttempts = 10)
    {
        $attempt = 0;
        $cid = null;

        do {
            $cid = $this->generateClientId($attempt);
            // use builder to check existence
            $exists = $this->db->table($this->table)->where('client_id', $cid)->get()->getRowArray();
            $attempt++;
            if ($attempt >= $maxAttempts) break;
        } while ($exists);

        return $cid;
    }
}
