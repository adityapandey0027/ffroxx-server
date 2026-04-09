<?php
namespace App\Models;

use CodeIgniter\Model;

/**
 * OtpRateLimitModel
 *
 * Model for implementing sliding window rate limiting to prevent OTP abuse
 * Supports multi-layered rate limiting: per-mobile, per-admin, per-IP
 *
 * @package App\Models
 */
class OtpRateLimitModel extends Model
{
    /**
     * @var string Table name
     */
    protected $table = 'otp_rate_limits';

    /**
     * @var string Primary key
     */
    protected $primaryKey = 'id';

    /**
     * @var string Return type
     */
    protected $returnType = 'array';

    /**
     * @var array Allowed fields for mass assignment
     */
    protected $allowedFields = [
        'admin_id',
        'identifier_type',
        'identifier_value',
        'attempt_count',
        'window_start',
        'window_ends_at'
    ];

    /**
     * @var bool Use timestamps (false, we manage manually)
     */
    protected $useTimestamps = false;

    /**
     * @var array Date fields
     */
    protected $dateFields = ['window_start', 'window_ends_at'];

    /**
     * Constructor
     *
     * Set timezone to Asia/Kolkata for consistency with other models
     */
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Kolkata');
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
     * Check if request is within rate limit
     *
     * Implements sliding window rate limiting:
     * - Cleans up expired windows first
     * - Finds active window for the identifier
     * - Creates new window if none exists
     * - Checks if limit exceeded
     *
     * @param string $identifierType Type of identifier ('mobile' or 'ip_address')
     * @param string $identifierValue Mobile number or IP address
     * @param int $maxAttempts Maximum attempts allowed in window
     * @param int $windowSeconds Window duration in seconds
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return bool True if within limit, false if exceeded
     */
    public function checkLimit(string $identifierType, string $identifierValue, int $maxAttempts, int $windowSeconds, int $adminId): bool
    {
        // Clean up expired windows first
        $this->cleanupExpired();

        // Find existing active window
        $activeWindow = $this->where('identifier_type', $identifierType)
            ->where('identifier_value', $identifierValue)
            ->where('admin_id', $adminId)
            ->where('window_ends_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->first();

        if ($activeWindow) {
            // Check if limit exceeded
            if ($activeWindow['attempt_count'] >= $maxAttempts) {
                log_message('info', "OtpRateLimitModel: Rate limit exceeded for {$identifierType}:{$identifierValue} (admin_id: {$adminId}) - {$activeWindow['attempt_count']}/{$maxAttempts}");
                return false;
            }

            // Increment attempt count
            $this->incrementAttempt($activeWindow['id']);
            return true;
        }

        // No active window exists, create new one
        $this->createWindow($identifierType, $identifierValue, $adminId, $windowSeconds);
        return true;
    }

    /**
     * Record an OTP attempt (increment counter)
     *
     * Finds active window and increments attempt count
     * Creates new window if none exists (1-hour default)
     *
     * @param string $identifierType Type of identifier ('mobile' or 'ip_address')
     * @param string $identifierValue Mobile number or IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return void
     */
    public function recordAttempt(string $identifierType, string $identifierValue, int $adminId): void
    {
        // Clean up expired windows first
        $this->cleanupExpired();

        // Find active window
        $activeWindow = $this->where('identifier_type', $identifierType)
            ->where('identifier_value', $identifierValue)
            ->where('admin_id', $adminId)
            ->where('window_ends_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->first();

        if ($activeWindow) {
            // Increment existing window
            $this->incrementAttempt($activeWindow['id']);
        } else {
            // Create new window with 1-hour default
            $this->createWindow($identifierType, $identifierValue, $adminId, 3600);
        }
    }

    /**
     * Check if request is allowed (alias with default values)
     *
     * Uses default rate limit: 3 attempts per hour
     *
     * @param string $identifierType Type of identifier ('mobile' or 'ip_address')
     * @param string $identifierValue Mobile number or IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return bool True if allowed, false if rate limited
     */
    public function isAllowed(string $identifierType, string $identifierValue, int $adminId): bool
    {
        $maxAttempts = (int) env('otp.max_attempts_per_hour', 3);
        $windowSeconds = 3600; // 1 hour

        return $this->checkLimit($identifierType, $identifierValue, $maxAttempts, $windowSeconds, $adminId);
    }

    /**
     * Clean up expired rate limit windows
     *
     * Removes expired windows to keep table size manageable
     *
     * @return int Number of deleted rows
     */
    public function cleanupExpired(): int
    {
        $deleted = $this->where('window_ends_at <', date('Y-m-d H:i:s'))->delete();
        return $this->db->affectedRows();
    }

    /**
     * Create a new rate limit window
     *
     * @param string $identifierType Type of identifier
     * @param string $identifierValue Mobile number or IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @param int $windowSeconds Window duration in seconds
     * @return int Insert ID
     */
    private function createWindow(string $identifierType, string $identifierValue, int $adminId, int $windowSeconds): int
    {
        $data = [
            'admin_id' => $adminId,
            'identifier_type' => $identifierType,
            'identifier_value' => $identifierValue,
            'attempt_count' => 1,
            'window_start' => date('Y-m-d H:i:s'),
            'window_ends_at' => date('Y-m-d H:i:s', strtotime("+{$windowSeconds} seconds"))
        ];

        $this->insert($data);
        return $this->db->insertID();
    }

    /**
     * Increment attempt count for existing window
     *
     * @param int $windowId Rate limit window ID
     * @return bool True if update successful
     */
    private function incrementAttempt(int $windowId): bool
    {
        // Use query builder with increment
        $this->set('attempt_count', 'attempt_count + 1', false)
            ->where('id', $windowId)
            ->update();

        return $this->db->affectedRows() > 0;
    }

    /**
     * Get current attempt count for an identifier
     *
     * Returns the number of attempts in the current active window
     *
     * @param string $identifierType Type of identifier
     * @param string $identifierValue Mobile number or IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return int Number of attempts in current window
     */
    public function getAttemptCount(string $identifierType, string $identifierValue, int $adminId): int
    {
        $window = $this->where('identifier_type', $identifierType)
            ->where('identifier_value', $identifierValue)
            ->where('admin_id', $adminId)
            ->where('window_ends_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->first();

        return $window ? (int) $window['attempt_count'] : 0;
    }

    /**
     * Reset rate limit for an identifier
     *
     * Deletes all active windows for the given identifier
     * Useful for admin overrides or testing
     *
     * @param string $identifierType Type of identifier
     * @param string $identifierValue Mobile number or IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return int Number of deleted rows
     */
    public function resetLimit(string $identifierType, string $identifierValue, int $adminId): int
    {
        $this->where('identifier_type', $identifierType)
            ->where('identifier_value', $identifierValue)
            ->where('admin_id', $adminId)
            ->delete();

        return $this->db->affectedRows();
    }

    /**
     * Check multiple rate limits (layered defense)
     *
     * Checks both mobile and IP rate limits
     * Returns detailed information about which limit was hit
     *
     * @param string $mobileNumber Mobile number
     * @param string $ipAddress IP address
     * @param int $adminId Admin ID for multi-tenant isolation
     * @return array Result with 'allowed' bool and 'reason' if blocked
     */
    public function checkLayeredLimits(string $mobileNumber, string $ipAddress, int $adminId): array
    {
        $result = [
            'allowed' => true,
            'reason' => null
        ];

        // Check mobile rate limit (primary defense)
        $mobileMax = (int) env('otp.max_attempts_per_hour', 3);
        if (!$this->checkLimit('mobile', $mobileNumber, $mobileMax, 3600, $adminId)) {
            $result['allowed'] = false;
            $result['reason'] = 'mobile_limit_exceeded';
            $result['message'] = "Too many OTP attempts for this mobile number. Please try again later.";
            return $result;
        }

        // Check IP rate limit (burst protection)
        $ipMax = (int) env('otp.max_ip_attempts_per_hour', 10);
        if (!$this->checkLimit('ip_address', $ipAddress, $ipMax, 3600, $adminId)) {
            $result['allowed'] = false;
            $result['reason'] = 'ip_limit_exceeded';
            $result['message'] = "Too many OTP attempts from your location. Please try again later.";
            return $result;
        }

        return $result;
    }
}
