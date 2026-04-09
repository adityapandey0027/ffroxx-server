<?php
namespace App\Models;

use CodeIgniter\Model;

/**
 * OtpLogModel
 *
 * Model for comprehensive OTP logging with multi-tenant isolation
 * Tracks OTP lifecycle from send to validation for billing and audit
 *
 * @package App\Models
 */
class OtpLogModel extends Model
{
    /**
     * @var string Table name
     */
    protected $table = 'otp_logs';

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
        'mobile_number',
        'country_code',
        'otp_code',
        'verification_id',
        'provider_name',
        'flow_type',
        'attempted_flow_type',
        'actual_flow_type',
        'delivery_status',
        'purpose',
        'status',
        'ip_address',
        'user_agent',
        'sent_at',
        'expires_at',
        'validated_at',
        'is_used'
    ];

    /**
     * @var bool Use timestamps (false, we manage manually)
     */
    protected $useTimestamps = false;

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
     * Log OTP send operation
     *
     * Hashes OTP code before storage for security
     * Sets default values for timestamps and status
     * Supports WhatsApp OTP with SMS fallback tracking
     *
     * @param array $data OTP data (mobile_number, otp_code, verification_id, etc.)
     * @return int Insert ID
     */
    public function logOtpSend(array $data): int
    {
        // Hash OTP code for security (don't store plaintext)
        $salt = env('messagecentral.otp_salt', 'default_salt');
        $data['otp_code'] = hash('sha256', $data['otp_code'] . $data['mobile_number'] . $salt);

        // Set default values for tracking fields (backward compatibility)
        // attempted_flow_type: What was requested (SMS or WHATSAPP)
        if (!isset($data['attempted_flow_type'])) {
            $data['attempted_flow_type'] = $data['flow_type'] ?? 'SMS';
        }
        // actual_flow_type: What actually succeeded (SMS or WHATSAPP)
        if (!isset($data['actual_flow_type'])) {
            $data['actual_flow_type'] = $data['flow_type'] ?? 'SMS';
        }
        // delivery_status: Direct delivery or fallback (WhatsApp->SMS)
        if (!isset($data['delivery_status'])) {
            $data['delivery_status'] = 'direct';
        }

        // Set default values
        $data['sent_at'] = date('Y-m-d H:i:s');
        $otpExpirySeconds = (int) env('messagecentral.otp_expiry_seconds', 300); // Default 5 minutes
        $data['expires_at'] = date('Y-m-d H:i:s', strtotime("+{$otpExpirySeconds} seconds"));
        $data['status'] = 'sent';
        $data['is_used'] = 0;

        // Ensure admin_id is set for multi-tenant isolation
        if (empty($data['admin_id'])) {
            if (defined('CLIENT_ID')) {
                $data['admin_id'] = getAdminIdFromClientId(CLIENT_ID);
            } else {
                log_message('error', 'OtpLogModel: admin_id not provided and CLIENT_ID not defined');
                throw new \Exception('admin_id is required for multi-tenant isolation');
            }
        }

        // Insert record
        $this->insert($data);
        return $this->db->insertID();
    }

    /**
     * Log OTP validation attempt
     *
     * Updates OTP log with validation status and API response
     *
     * @param int $otpLogId OTP log record ID
     * @param string $status Validation status ('verified' or 'failed')
     * @param array $apiResponse API response data
     * @return bool True if update successful
     */
    public function logOtpValidation(int $otpLogId, string $status, array $apiResponse): bool
    {
        $updateData = [
            'status' => $status,
            'validated_at' => date('Y-m-d H:i:s')
        ];

        // Mark as used if verified
        if ($status === 'verified') {
            $updateData['is_used'] = 1;
        }

        // Store API response in user_agent field (temporary reuse)
        // In future, add dedicated response field if needed
        $updateData['user_agent'] = json_encode($apiResponse);

        // Ensure admin_id is maintained for security
        $this->update([$otpLogId], $updateData);

        return $this->db->affectedRows() > 0;
    }

    /**
     * Mark OTP as verified
     *
     * Updates status to verified and marks as used
     *
     * @param int $otpLogId OTP log record ID
     * @return bool True if update successful
     */
    public function markAsVerified(int $otpLogId): bool
    {
        $updateData = [
            'status' => 'verified',
            'is_used' => 1,
            'validated_at' => date('Y-m-d H:i:s')
        ];

        // Check if record exists and is still 'sent' before updating
        $exists = $this->where('id', $otpLogId)
                      ->where('status', 'sent')
                      ->first();

        if (!$exists) {
            log_message('warning', "markAsVerified: OTP log {$otpLogId} not found or already used/verified");
            return false;
        }

        $this->update([$otpLogId], $updateData);
        $affected = $this->db->affectedRows();

        if ($affected === 0) {
            log_message('error', "markAsVerified: Failed to update OTP log {$otpLogId} - no rows affected");
        }

        return $affected > 0;
    }

    /**
     * Get latest valid OTP for a mobile number
     *
     * Retrieves the most recent unexpired OTP for the given mobile number and admin
     *
     * @param string $mobileNumber Mobile number
     * @param int $adminId Admin ID for multi-tenant isolation
     * @param string|null $purpose Optional purpose filter (SignUp, ResetPassword, Login)
     * @return array|null OTP log record or null if not found
     */
    public function getLatestOtp(string $mobileNumber, int $adminId, ?string $purpose = null): ?array
    {
        $query = $this->where('mobile_number', $mobileNumber)
            ->where('admin_id', $adminId)
            ->where('status', 'sent')
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC');

        // Add purpose filter if provided
        if ($purpose !== null) {
            $query->where('purpose', $purpose);
        }

        $result = $query->first();
        return $result ? $result : null;
    }

    /**
     * Mark expired OTPs
     *
     * Updates all expired OTPs to 'expired' status
     * Should be run periodically (e.g., cron job) to clean up stale records
     *
     * @return int Number of affected rows
     */
    public function markExpired(): int
    {
        $data = [
            'status' => 'expired'
        ];

        $this->where('expires_at <', date('Y-m-d H:i:s'))
            ->where('status', 'sent')
            ->update($data);

        return $this->db->affectedRows();
    }

    /**
     * Get OTP statistics for an admin
     *
     * Returns OTP usage statistics for a given admin and date range
     *
     * @param int $adminId Admin ID
     * @param string $startDate Start date (Y-m-d)
     * @param string $endDate End date (Y-m-d)
     * @return array Statistics by status and purpose
     */
    public function getStatistics(int $adminId, string $startDate, string $endDate): array
    {
        $stats = [
            'total' => 0,
            'sent' => 0,
            'verified' => 0,
            'failed' => 0,
            'expired' => 0,
            'by_purpose' => []
        ];

        $results = $this->select('status, purpose, COUNT(*) as count')
            ->where('admin_id', $adminId)
            ->where('sent_at >=', $startDate . ' 00:00:00')
            ->where('sent_at <=', $endDate . ' 23:59:59')
            ->groupBy('status, purpose')
            ->find();

        foreach ($results as $row) {
            $stats['total'] += $row['count'];
            $stats[$row['status']] = ($stats[$row['status']] ?? 0) + $row['count'];

            $purpose = $row['purpose'];
            if (!isset($stats['by_purpose'][$purpose])) {
                $stats['by_purpose'][$purpose] = ['total' => 0, 'verified' => 0, 'failed' => 0];
            }
            $stats['by_purpose'][$purpose]['total'] += $row['count'];
            $stats['by_purpose'][$purpose][$row['status']] = ($stats['by_purpose'][$purpose][$row['status']] ?? 0) + $row['count'];
        }

        return $stats;
    }

    /**
     * Verify OTP code
     *
     * Checks if the provided code matches the stored hashed OTP
     *
     * @param string $mobileNumber Mobile number
     * @param int $adminId Admin ID
     * @param string $code OTP code to verify
     * @return array|null OTP record if valid, null otherwise
     */
    public function verifyOtpCode(string $mobileNumber, int $adminId, string $code): ?array
    {
        $salt = env('messagecentral.otp_salt', 'default_salt');
        $hashedCode = hash('sha256', $code . $mobileNumber . $salt);

        $otp = $this->where('mobile_number', $mobileNumber)
            ->where('admin_id', $adminId)
            ->where('otp_code', $hashedCode)
            ->where('status', 'sent')
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->where('is_used', 0)
            ->orderBy('id', 'DESC')
            ->first();

        return $otp ? $otp : null;
    }
}
