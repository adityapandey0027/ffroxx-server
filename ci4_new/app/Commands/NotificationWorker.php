<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\NotificationQueue;
use App\Models\NotificationLogs;

class NotificationWorker extends BaseCommand
{
    protected $group = 'Notification';
    protected $name = 'notification:worker';
    protected $description = 'Process pending notifications from queue';

    public function run(array $params = [])
    {
        $admin_id = $params[0] ?? null;

        if (empty($admin_id)) {
            CLI::error('Admin ID parameter is required!');
            CLI::write('Usage: php spark notification:worker [admin_id]');
            return;
        }

        $queue = new NotificationQueue();
        $logs = new NotificationLogs();

        CLI::write("Starting notification worker for admin_id: {$admin_id}...");

        $pending = $queue->getPending(50, $admin_id);

        if (empty($pending)) {
            CLI::write('No pending notifications.');
            return;
        }

        CLI::write('Processing ' . count($pending) . ' notifications...');

        $processed = 0;
        $sent = 0;
        $failed = 0;

        foreach ($pending as $item) {
            $processed++;

            // Send notification
            $result = send_notification($item->device_token, $item->title, $item->body);

            // Log to notification_logs with admin_id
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
                CLI::write("✓ Sent to {$item->cust_code}");
            } else {
                $queue->incrementAttempt($item->id);

                // Check if max attempts reached
                $item->attempts++;
                if ($item->attempts >= $item->max_attempts) {
                    $queue->markAsFailed($item->id, 'Max attempts reached');
                    $failed++;
                    CLI::write("✗ Failed to {$item->cust_code} (max attempts)");
                } else {
                    CLI::write("⚠ Failed to {$item->cust_code} (will retry)");
                }
            }
        }

        CLI::write("Done! Processed: {$processed}, Sent: {$sent}, Failed: {$failed}");
    }
}
