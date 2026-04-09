<?php
namespace App\Models;

use CodeIgniter\Model;

class NotificationLogs extends Model
{
    protected $table = 'notification_logs';
    protected $primaryKey = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['notification_id', 'admin_id', 'cust_code', 'device_token', 'title', 'body', 'status', 'expo_response', 'http_code', 'error_message', 'created_at'];

    /**
     * Log notification attempt
     */
    public function logAttempt($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->insert($data);
    }

    /**
     * Get logs by customer code with admin_id filtering for multi-tenant isolation
     *
     * Backward compatible - handles both old and new calling conventions:
     * - Old: getByCustomer($cust_code, $limit)
     * - New: getByCustomer($cust_code, $admin_id, $limit)
     *
     * @param string $cust_code Customer code
     * @param int|null $admin_id Admin ID for multi-tenant filtering (or $limit in old calls)
     * @param int|null $limit Limit number of results (or null in old calls)
     * @return array
     */
    public function getByCustomer($cust_code, $admin_id = null, $limit = null)
    {
        // Handle backward compatibility: if called with ($cust_code, $limit) pattern
        $args = func_get_args();
        if (count($args) === 2 && is_numeric($admin_id)) {
            // Old calling convention: getByCustomer($cust_code, $limit)
            $limit = $admin_id;
            $admin_id = null;
        }
        if ($limit === null) {
            $limit = 50;
        }

        $query = $this->where('cust_code', $cust_code)
            ->orderBy('created_at', 'DESC')
            ->limit($limit);

        // Filter by admin_id for multi-tenant isolation
        if ($admin_id !== null) {
            $query->where('admin_id', $admin_id);
        }

        return $query->get()->getResult();
    }

    /**
     * Get failed notifications for retry with admin_id filtering
     *
     * Backward compatible - handles both old and new calling conventions:
     * - Old: getFailedForRetry($hours)
     * - New: getFailedForRetry($admin_id, $hours)
     *
     * @param int|null $admin_id Admin ID for multi-tenant filtering (or $hours in old calls)
     * @param int|null $hours Hours to look back (or null in old calls)
     * @return array
     */
    public function getFailedForRetry($admin_id = null, $hours = null)
    {
        // Handle backward compatibility: if called with ($hours) pattern
        $args = func_get_args();
        if (count($args) === 1 && is_numeric($admin_id)) {
            // Old calling convention: getFailedForRetry($hours)
            $hours = $admin_id;
            $admin_id = null;
        }
        if ($hours === null) {
            $hours = 24;
        }

        $query = $this->where('status', 'failed')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime("-{$hours} hours")))
            ->orderBy('created_at', 'DESC');

        // Filter by admin_id for multi-tenant isolation
        if ($admin_id !== null) {
            $query->where('admin_id', $admin_id);
        }

        return $query->get()->getResult();
    }
}
