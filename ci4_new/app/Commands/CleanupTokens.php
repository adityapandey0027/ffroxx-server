<?php
namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\Notification_model;

class CleanupTokens extends BaseCommand
{
    protected $group = 'Notification';
    protected $name = 'notification:cleanup';
    protected $description = 'Remove invalid/expired device tokens';

    public function run(array $params = [])
    {
        $db = db_connect();
        $notification = new Notification_model();

        CLI::write('Starting token cleanup...');

        // Get tokens that haven't been used in 6 months
        $old_tokens = $db->query("
            SELECT dt.cust_code, dt.token
            FROM device_token dt
            LEFT JOIN notification_logs nl ON nl.device_token = dt.token
            GROUP BY dt.token
            HAVING MAX(nl.created_at) < DATE_SUB(NOW(), INTERVAL 6 MONTH)
               OR MAX(nl.created_at) IS NULL
        ")->getResult();

        $removed = 0;
        foreach ($old_tokens as $token) {
            // Verify token is still invalid with a test notification
            // (Optional - Expo provides receipt API)

            $db->table('device_token')->where('token', $token->token)->delete();
            $removed++;
            CLI::write("Removed old token for: {$token->cust_code}");
        }

        CLI::write("Cleanup complete. Removed {$removed} tokens.");
    }
}
