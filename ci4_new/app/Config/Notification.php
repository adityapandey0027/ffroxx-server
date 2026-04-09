<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class Notification extends BaseConfig
{
    /**
     * Enable queue processing
     * - true: Notifications are queued and processed by cron (async, reliable)
     * - false: Notifications are sent immediately (sync, faster but less reliable)
     *
     * You can change this dynamically via .env file:
     * NOTIFICATION_USE_QUEUE=true
     */
    public $useQueue = true;

    /**
     * Expo Push API endpoint
     */
    public $expoApiUrl = 'https://exp.host/--/api/v2/push/send';

    /**
     * Request timeout in seconds
     */
    public $timeout = 10;

    /**
     * Batch timeout in seconds
     */
    public $batchTimeout = 30;

    /**
     * Max chunk size for batch notifications
     */
    public $batchSize = 99;

    /**
     * Max retry attempts
     */
    public $maxRetries = 3;

    /**
     * Queue batch size (how many to process per worker run)
     */
    public $queueBatchSize = 50;

    /**
     * Enable detailed logging
     */
    public $enableLogging = true;

    /**
     * Log failed notifications
     */
    public $logFailedNotifications = true;

    public function __construct()
    {
        parent::__construct();

        // Allow override via .env file
        $envValue = env('NOTIFICATION_USE_QUEUE', null);
        if ($envValue !== null) {
            $this->useQueue = filter_var($envValue, FILTER_VALIDATE_BOOLEAN);
        }
    }
}
