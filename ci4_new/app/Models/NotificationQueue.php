<?php
namespace App\Models;

use CodeIgniter\Model;

class NotificationQueue extends Model
{
    protected $table = 'notification_queue';
    protected $primaryKey = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['admin_id', 'cust_code', 'device_token', 'title', 'body', 'status', 'attempts', 'error_message'];

    /**
     * Add notifications to queue
     *
     * @param array $cust_codes Array of customer codes
     * @param string $title Notification title
     * @param string $body Notification body
     * @param int $admin_id Admin ID for multi-tenant isolation
     * @return int Number of notifications queued
     */
    public function addToQueue($cust_codes, $title, $body, $admin_id)
    {
        $data = [];
        $notification_model = new Notification_model();

        foreach ($cust_codes as $cust_code) {
            $token_data = $notification_model->getUserDeviceToken($cust_code, $admin_id);
            if ($token_data && !empty($token_data->token)) {
                $data[] = [
                    'admin_id' => $admin_id,
                    'cust_code' => $cust_code,
                    'device_token' => $token_data->token,
                    'title' => $title,
                    'body' => $body,
                    'status' => 'pending',
                    'attempts' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ];
            }
        }

        if (!empty($data)) {
            $this->insertBatch($data);
        }

        return count($data);
    }

    /**
     * Get pending notifications
     * @param int $limit Number of notifications to retrieve
     * @param int|null $admin_id Admin ID for multi-tenant isolation
     */
    public function getPending($limit = 50, $admin_id = null)
    {
        $query = $this->where('status', 'pending')
            ->where('attempts < max_attempts')
            ->orderBy('created_at', 'ASC')
            ->limit($limit);

        // Filter by admin_id for multi-tenant isolation
        if ($admin_id !== null) {
            $query->where('admin_id', $admin_id);
        }

        return $query->get()->getResult();
    }

    /**
     * Mark as sent
     */
    public function markAsSent($id)
    {
        return $this->update($id, [
            'status' => 'sent',
            'sent_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Mark as failed
     */
    public function markAsFailed($id, $error)
    {
        $this->db->query("UPDATE notification_queue SET attempts = attempts + 1, error_message = ?, status = 'failed' WHERE id = ?", [$error, $id]);
    }

    /**
     * Increment attempt count
     */
    public function incrementAttempt($id)
    {
        $this->db->query("UPDATE notification_queue SET attempts = attempts + 1 WHERE id = ?", [$id]);
    }
}
