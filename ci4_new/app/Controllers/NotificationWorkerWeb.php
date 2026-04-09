<?php
namespace App\Controllers;

use CodeIgniter\RESTful\ResourceController;
use App\Models\NotificationQueue;
use App\Models\NotificationLogs;

class NotificationWorkerWeb extends ResourceController
{
    /**
     * Web endpoint to process notification queue
     * Call this via cPanel cron: wget -q -O - "https://yoursite.com/notification-worker/process?secret=YOUR_SECRET_KEY"
     */
    public function process()
    {
        // Simple secret key protection (you can change this)
        $secret = env('NOTIFICATION_WORKER_SECRET', 'change_this_secret_key_123');
        $provided_secret = $this->request->getGet('secret');

        if ($provided_secret !== $secret) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        // Get admin_id from query parameter
        $admin_id = $this->request->getGet('admin_id');

        if (empty($admin_id)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'admin_id parameter is required'
            ])->setStatusCode(400);
        }

        $queue = new NotificationQueue();
        $logs = new NotificationLogs();

        $pending = $queue->getPending(50, $admin_id);

        if (empty($pending)) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'No pending notifications', 'processed' => 0]);
        }

        $processed = 0;
        $sent = 0;
        $failed = 0;

        foreach ($pending as $item) {
            $processed++;

            // Send notification
            $result = send_notification($item->device_token, $item->title, $item->body);

            // Log to notification_logs - preserve admin_id for multi-tenant isolation
            $logs->insert([
                'admin_id' => $item->admin_id,
                'cust_code' => $item->cust_code,
                'device_token' => $item->device_token,
                'title' => $item->title,
                'body' => $item->body,
                'status' => $result ? 'sent' : 'failed',
                'created_at' => date('Y-m-d H:i:s')
            ]);

            if ($result) {
                $queue->markAsSent($item->id);
                $sent++;
            } else {
                $queue->incrementAttempt($item->id);

                // Check if max attempts reached
                $item->attempts++;
                if ($item->attempts >= $item->max_attempts) {
                    $queue->markAsFailed($item->id, 'Max attempts reached');
                    $failed++;
                }
            }
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Processed notifications',
            'processed' => $processed,
            'sent' => $sent,
            'failed' => $failed
        ]);
    }

    /**
     * Simple status endpoint to check queue
     */
    public function status()
    {
        $secret = env('NOTIFICATION_WORKER_SECRET', 'change_this_secret_key_123');
        $provided_secret = $this->request->getGet('secret');

        if ($provided_secret !== $secret) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $db = db_connect();

        $queued = $db->table('notification_queue')->where('status', 'pending')->countAllResults();
        $sent_today = $db->table('notification_logs')
            ->where('status', 'sent')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-24 hours')))
            ->countAllResults();
        $failed_today = $db->table('notification_logs')
            ->where('status', 'failed')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-24 hours')))
            ->countAllResults();

        return $this->response->setJSON([
            'status' => 'success',
            'queued' => $queued,
            'sent_today' => $sent_today,
            'failed_today' => $failed_today
        ]);
    }
}
