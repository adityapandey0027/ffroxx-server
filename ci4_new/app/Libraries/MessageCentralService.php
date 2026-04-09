<?php
namespace App\Libraries;

use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\I18n\Time;

/**
 * MessageCentralService
 *
 * MessageCentral API integration library for OTP send/validate operations
 * Handles authentication token caching and API communication
 *
 * @package App\Libraries
 */
class MessageCentralService
{
    /**
     * @var CURLRequest HTTP client for API calls
     */
    private $client;

    /**
     * @var string MessageCentral customer ID
     */
    private $customerId;

    /**
     * @var string Base64 encoded MessageCentral password/key
     */
    private $encodedPassword;

    /**
     * @var string MessageCentral API base URL
     */
    private $baseUrl = 'https://cpaas.messagecentral.com';

    /**
     * @var string|null Cached authentication token
     */
    private $authToken;

    /**
     * @var int|null Token expiry timestamp
     */
    private $tokenExpiry;

    /**
     * Constructor
     *
     * Initialize CURLRequest client and load configuration
     * Priority: Database > Environment Variables
     */
    public function __construct($customerId = null, $password = null)
    {
        $this->client = \Config\Services::curlrequest();

        if (!empty($customerId) && !empty($password)) {
            $this->customerId = $customerId;
            $this->encodedPassword = $password;

            log_message('info', "MessageCentralService: Credentials from CONTROLLER");
        } else {
            $this->loadConfigFromDatabase();

            if (empty($this->customerId) || $this->customerId === 'YOUR_CUSTOMER_ID_HERE') {
                $this->customerId = env('messagecentral.customer_id');
                log_message('info', "MessageCentralService: CustomerId from ENV - {$this->customerId}");
            } else {
                log_message('info', "MessageCentralService: CustomerId from DATABASE - {$this->customerId}");
            }

            if (empty($this->encodedPassword) || $this->encodedPassword === 'YOUR_PASSWORD_HERE') {
                $this->encodedPassword = env('messagecentral.password');
                log_message('info', "MessageCentralService: Password from ENV");
            } else {
                log_message('info', "MessageCentralService: Password from DATABASE (length: " . strlen($this->encodedPassword) . ")");
            }
        }

        $this->tokenExpiry = null;
    }

    /**
     * Load MessageCentral configuration from database for current admin
     *
     * Loads customerId and key (Base64 password) from database
     * Per MessageCentral docs, we need these to generate auth tokens
     *
     * @return void
     */
    private function loadConfigFromDatabase()
    {
        try {
            $db = \Config\Database::connect();

            // Get admin_id from CLIENT_ID if defined
            $admin_id = null;
            if (defined('CLIENT_ID')) {
                $admin_id = getAdminIdFromClientId(CLIENT_ID);
            }

            if ($admin_id) {
                $query = $db->table('tbl_sms_settings')
                    ->select('messagecentral_customer_id, messagecentral_key')
                    ->where('admin_id', $admin_id)
                    ->where('is_active', 1)
                    ->get();

                $result = $query->getRowArray();

                if ($result) {
                    $this->customerId = $result['messagecentral_customer_id'] ?? null;
                    $this->encodedPassword = $result['messagecentral_key'] ?? null;
                    log_message('info', "MessageCentralService: Loaded credentials from database for admin_id: {$admin_id}");
                }
            }
        } catch (\Exception $e) {
            log_message('error', 'MessageCentralService: Failed to load config from database - ' . $e->getMessage());
        }
    }

    /**
     * Get authentication token from MessageCentral API
     *
     * Per MessageCentral documentation:
     * - Always generate a fresh token before each OTP operation
     * - Token is generated using customerId + key (Base64 password)
     * - Token must be included in authToken header for all API calls
     *
     * @return string|null Authentication token or null on failure
     */
    public function getAuthToken()
    {
        // Check if we have the required credentials
        if (empty($this->customerId) || empty($this->encodedPassword)) {
            log_message('error', 'MessageCentralService: Missing credentials - customerId or key not configured');
            return null;
        }

        log_message('info', 'MessageCentralService: Generating fresh token using customerId: ' . $this->customerId);

        try {
            $url = $this->baseUrl . '/auth/v1/authentication/token';
            $params = [
                'customerId' => $this->customerId,
                'key' => $this->encodedPassword,
                'scope' => 'NEW',
                'country' => env('messagecentral.country_code', '91'),
                'email' => env('messagecentral.email', '')
            ];

            $response = $this->client->get($url, [
                'query' => $params,
                'timeout' => 15,
                'headers' => [
                    'Accept' => 'application/json'
                ]
            ]);

            if ($response->getStatusCode() === 200) {
                $body = json_decode($response->getBody(), true);

                log_message('info', 'MessageCentralService: Token API response - ' . json_encode($body));

                if (isset($body['token'])) {
                    $this->authToken = $body['token'];
                    log_message('info', 'MessageCentralService: Successfully generated new auth token. Token length: ' . strlen($this->authToken));
                    return $this->authToken;
                } else {
                    log_message('error', 'MessageCentralService: Token not found in response - ' . json_encode($body));
                }
            } else {
                log_message('error', 'MessageCentralService: Auth request failed with status ' . $response->getStatusCode() . ' - ' . $response->getBody());
            }

        } catch (\Exception $e) {
            log_message('error', 'MessageCentralService: Exception during getAuthToken - ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Check if a string is a valid JWT token
     *
     * @param string $token Token to validate
     * @return bool True if valid JWT format
     */
    private function isValidJwt(string $token): bool
    {
        $parts = explode('.', $token);
        return count($parts) === 3;
    }

    /**
     * Send OTP to a mobile number
     *
     * @param string $mobileNumber Mobile number (without country code)
     * @param string $flowType Delivery flow type ('SMS' or 'WHATSAPP')
     * @param int $otpLength Length of OTP code (default: 6)
     * @return array Response from MessageCentral API
     * @throws \Exception On CURL errors
     */
    public function sendOtp(string $mobileNumber, string $flowType = 'SMS', int $otpLength = 6): array
    {
        $token = $this->getAuthToken();

        if (!$token) {
            throw new \Exception('Failed to obtain authentication token');
        }

        try {
            $url = $this->baseUrl . '/verification/v3/send';

            $params = [
                'countryCode' => env('messagecentral.country_code', '91'),
                'flowType' => $flowType,
                'mobileNumber' => $mobileNumber,
                'otpLength' => $otpLength
            ];

            // Build URL with query string (same as curl)
            $queryString = http_build_query($params);
            $fullUrl = $url . '?' . $queryString;

            log_message('info', "MessageCentralService: SendOtp URL: {$fullUrl}");
            log_message('info', "MessageCentralService: SendOtp Token: {$token}");

            // Use raw curl instead of CodeIgniter's CURLRequest
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $fullUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'authToken: ' . $token,
                'Accept: application/json'
            ]);

            $responseBody = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                log_message('error', "MessageCentralService: CURL error - " . $curlError);
                throw new \Exception('CURL error: ' . $curlError);
            }

            log_message('info', "MessageCentralService: SendOtp HTTP {$httpCode}, Response: {$responseBody}");

            $body = json_decode($responseBody, true);

            if ($httpCode === 200 || $httpCode === 201) {
                log_message('info', "MessageCentralService: OTP sent successfully to {$mobileNumber}. Full response: " . json_encode($body));
                return $body;
            } else {
                log_message('error', "MessageCentralService: OTP send failed with status {$httpCode} - " . json_encode($body));
                return [
                    'success' => false,
                    'status' => $httpCode,
                    'response' => $body
                ];
            }

        } catch (\Exception $e) {
            log_message('error', 'MessageCentralService: Exception during sendOtp - ' . $e->getMessage());
            log_message('error', 'MessageCentralService: Request params - ' . json_encode([
                'mobileNumber' => $mobileNumber,
                'flowType' => $flowType,
                'countryCode' => env('messagecentral.country_code', '91'),
                'otpLength' => $otpLength
            ]));
            throw $e;
        }
    }

    /**
     * Validate OTP code
     *
     * @param string $verificationId Verification ID from sendOtp response
     * @param string $code OTP code entered by user
     * @param string $flowType Delivery flow type ('SMS' or 'WHATSAPP')
     * @return array Response from MessageCentral API
     * @throws \Exception On CURL errors
     */
    public function validateOtp(string $verificationId, string $code, string $flowType = 'SMS'): array
    {
        $token = $this->getAuthToken();

        if (!$token) {
            throw new \Exception('Failed to obtain authentication token');
        }

        try {
            $url = $this->baseUrl . '/verification/v3/validateOtp';

            $params = [
                'verificationId' => $verificationId,
                'code' => $code,
                'flowType' => $flowType
            ];

            $response = $this->client->get($url, [
                'query' => $params,
                'timeout' => 10,
                'headers' => [
                    'authToken' => $token,
                    'Accept' => 'application/json'
                ]
            ]);

            $body = json_decode($response->getBody(), true);

            if ($response->getStatusCode() === 200) {
                $status = $body['status'] ?? $body['responseCode'] ?? $body['message'] ?? 'unknown';
                log_message('info', "MessageCentralService: OTP validation result - {$status}, Full response: " . json_encode($body));
                return $body;
            } else {
                log_message('error', "MessageCentralService: OTP validation failed with status {$response->getStatusCode()} - " . json_encode($body));
                return [
                    'success' => false,
                    'status' => $response->getStatusCode(),
                    'response' => $body
                ];
            }

        } catch (\Exception $e) {
            log_message('error', 'MessageCentralService: Exception during validateOtp - ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check if service is properly configured
     *
     * @return bool True if credentials are configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->customerId) && !empty($this->encodedPassword);
    }
}
