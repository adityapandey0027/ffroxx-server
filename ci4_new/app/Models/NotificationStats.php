<?php
namespace App\Models;

use CodeIgniter\Model;

class NotificationStats extends Model
{
    /**
     * Get notification statistics
     */
    public function getStats($admin_id = null)
    {
        $db = db_connect();

        $stats = [];

        // Total queued
        $queuedQuery = $db->table('notification_queue')->where('status', 'pending');
        if ($admin_id !== null) {
            $queuedQuery->where('admin_id', $admin_id);
        }
        $stats['queued'] = $queuedQuery->countAllResults();

        // Sent in last 24 hours
        $sentQuery = $db->table('notification_logs')
            ->where('status', 'sent')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-24 hours')));
        if ($admin_id !== null) {
            $sentQuery->where('admin_id', $admin_id);
        }
        $stats['sent_24h'] = $sentQuery->countAllResults();

        // Failed in last 24 hours
        $failedQuery = $db->table('notification_logs')
            ->where('status', 'failed')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-24 hours')));
        if ($admin_id !== null) {
            $failedQuery->where('admin_id', $admin_id);
        }
        $stats['failed_24h'] = $failedQuery->countAllResults();

        // Success rate
        $total = $stats['sent_24h'] + $stats['failed_24h'];
        $stats['success_rate'] = $total > 0 ? round(($stats['sent_24h'] / $total) * 100, 2) : 0;

        // Active device tokens
        $builder = $db->table('device_token');
        if ($admin_id) {
            $builder->join('customers', 'customers.cust_code = device_token.cust_code')
                ->where('customers.admin_id', $admin_id);
        }
        $stats['active_tokens'] = $builder->countAllResults(false);

        return $stats;
    }
}
