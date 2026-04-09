<?php
namespace App\Models;

use CodeIgniter\Model;

class Login_model extends Model
{
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Validate user login
     *
     * @param array $condition
     * @return object
     * @throws \Exception
     */
    public function validate_login(string $email, string $password): array
    {
        $sql = "SELECT 
            a.*,
            LOWER(r.role_name) AS role
        FROM tbl_admin_login a
        INNER JOIN tbl_role r ON r.role_id = a.role_id
        WHERE a.email = ?
        LIMIT 1";

        $user = $this->db->query($sql, [$email])->getRowArray();

        if( is_null($user) ) {
            throw new \Exception("No user found with this email");
        }

        if( md5($password) != $user['password'] ) {
            throw new \Exception("Password does not match");
        }

        return $user;
    }

}
