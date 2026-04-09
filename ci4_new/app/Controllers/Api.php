<?php
namespace App\Controllers;

use App\Models\Wallet;
use App\Models\OtpLogModel;
use App\Libraries\MessageCentralService;

class Api extends BaseController
{
    ## Response Check Types
    private $CHECK_TYPE_SUCCESS = 'success';
    private $CHECK_TYPE_FAILURE = 'failure';

    ## Purpose Opening Balance
    private $PURPOSE_OPENING_BALANCE = 'Opening Balance';

    ## Wallet Transaction Types
    private $TYPE_CREDIT = 'CR';
    private $TYPE_DEBIT = 'DR';

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        date_default_timezone_set('Asia/Kolkata');
    }

    /**
     * @Desc: Return Server Time
     */
    public function gettime()
    {
        $date = date('Y-m-d');
        $time = date('H:i:s');

        $response = [];
        $response['date'] = $date;
        $response['time'] = $time;
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Generate User Code
     */
    private function generate_customer_code()
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Get the highest customer code for this admin
        $last_code = $this->db->table('customers')
            ->select('cust_code')
            ->where('admin_id', $admin_id)
            ->like('cust_code', 'CUST' . $admin_id, 'after')
            ->orderBy('cust_code', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        if ($last_code) {
            // Extract the numeric part and increment
            $last_sequence = (int)substr($last_code->cust_code, -6);
            $next_id = $last_sequence + 1;
        } else {
            // First customer for this admin
            $next_id = 1;
        }

        // Format: CUST + admin_id + 6-digit sequence
        // Example: CUST13000001 for admin 13, 1st customer
        return 'CUST' . $admin_id . str_pad($next_id, 6, "0", STR_PAD_LEFT);
    }

    public function generate_customer_codes()
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Get the highest customer code for this admin
        $last_code = $this->db->table('customers')
            ->select('cust_code')
            ->where('admin_id', $admin_id)
            ->like('cust_code', 'CUST' . $admin_id, 'after')
            ->orderBy('cust_code', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        if ($last_code) {
            // Extract the numeric part and increment
            $last_sequence = (int)substr($last_code->cust_code, -6);
            $next_id = $last_sequence + 1;
        } else {
            // First customer for this admin
            $next_id = 1;
        }

        // Format: CUST + admin_id + 6-digit sequence
        $code = 'CUST' . $admin_id . str_pad($next_id, 6, "0", STR_PAD_LEFT);
        return $this->response->setBody($code);
    }

    /**
     * @Desc: Send OTP
     */
    public function send_otp($mobile, $msg, $mcode)
    {
        $query = $this->db->table('tbl_sms_settings')
            ->select('api AS api_key, sender_id, url, sms_qty')
            ->where('is_active', 1)
            ->get();

        $data = $query->getRowArray();

        $message = rawurlencode($msg);
        $request_data = array(
            'apikey' => urlencode($data['api_key']),
            'numbers' => $mobile,
            "sender" => urlencode($data['sender_id']),
            "message" => $message
        );

        // SMS deduction disabled - MessageCentral sendOtp() handles it
        // This prevents double-deduction since frontend calls both verify_mobile and sendOtp
        // $set = array(
        //     'sms_qty' => $data['sms_qty'] - 1
        // );
        // $this->db->table('tbl_sms_settings')->where('api', $data['api_key'])->update($set);

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'data' => array(
                'mobile' => $mobile,
                'mcode' => (string) $mcode
            )
        );

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Verify Mobile Number, & send OTP if verification is success
     */
    public function verify_mobile()
    {
        $mobile = $this->request->getPost('mobile');
        $purpose = $this->request->getPost('purpose');

        $query = $this->db->table('customers')
            ->select('id')
            ->where('mobile', $mobile)
            ->where('admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->get();

        if ($purpose === "SignUp") {
            $mcode = rand(1111, 9999);
            $msg = "OTP for SignUp as a customer is " . $mcode . ". Don't share OTP with anyone for security reasons";

            ## Check for SignUp
            if ($query->getNumRows() === 0) {
                return $this->send_otp($mobile, $msg, $mcode);
            } else {
                $response = array(
                    'check' => $this->CHECK_TYPE_FAILURE,
                    'message' => 'Mobile No. is already exist'
                );
                return $this->response->setJSON($response);
            }
        } else {
            ## Check for Reset Password
            if ($query->getNumRows() === 1) {
                $mcode = rand(1111, 9999);
                $msg = "OTP for forgot password is $mcode. Don't share OTP with anyone for security reasons.";
                return $this->send_otp($mobile, $msg, $mcode);
            } else {
                $response = array(
                    'check' => $this->CHECK_TYPE_FAILURE,
                    'message' => 'Account not exist'
                );
                return $this->response->setJSON($response);
            }
        }
    }

    /**
     * @Desc: Customer Sign Up
     */
    public function signup()
    {
        $wallet = new Wallet();

        $cutomer_code = $this->generate_customer_code();
        $datetime = date('Y-m-d H:i:s');
        $default_amount = 0;
        $current_admin_id = getAdminIdFromClientId(CLIENT_ID);

        // MOBILE DUPLICATE CHECK
        $mobile = trim($this->request->getPost('mobile'));

        $existingCustomer = $this->db->table('customers')
            ->where('mobile', $mobile)
            ->where('is_deleted', '0')
            ->get()
            ->getRowArray();

        if ($existingCustomer) {
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer already exists with this mobile number'
            ]);
        }

        // REFERRAL CODE VALIDATION
        $referralCode = $this->request->getPost('referralCode');
        $referrer_cust_code = null;

        $REFERRER_BONUS_AMOUNT = 10;
        $REFERRAL_BONUS_AMOUNT = 20;

        if (!empty($referralCode)) {
            $referrer_query = $this->db->table('customers')
                ->select('cust_code, is_deleted')
                ->where('cust_code', $referralCode)
                ->where('is_deleted', '0')
                ->get();

            if ($referrer_query->getNumRows() === 1) {
                $referrer = $referrer_query->getRowArray();
                $referrer_cust_code = $referrer['cust_code'];
            }
        }

        // PREPARE DATA
        $data = [
            'cust_code' => $cutomer_code,
            'full_name' => ucwords(strtolower($this->request->getPost('full_name'))),
            'mobile' => $mobile,
            'password' => md5($this->request->getPost('password')),
            'm_verified' => 'Y',
            'mcode' => $this->request->getPost('mcode'),
            'created_on' => $datetime,
            'admin_id' => $current_admin_id
        ];

        // TRANSACTION START
        $this->db->transStart();

        try {
            $this->db->table('customers')->insert($data);
            $id = $this->db->insertID();
            $data['id'] = $id;

            // Opening balance
            $wallet_transaction_data = [
                'cust_code' => $cutomer_code,
                'amount' => $default_amount,
                'purpose' => $this->PURPOSE_OPENING_BALANCE,
                'type' => $this->TYPE_CREDIT,
                'admin_id' => $current_admin_id,
            ];
            $wallet->add_transaction($wallet_transaction_data);

            // REFERRAL BONUS
            if (!empty($referrer_cust_code)) {

                // New user bonus
                $wallet->add_transaction([
                    'cust_code' => $cutomer_code,
                    'amount' => $REFERRAL_BONUS_AMOUNT,
                    'purpose' => 'Referral Bonus',
                    'type' => $this->TYPE_CREDIT,
                    'admin_id' => $current_admin_id,
                ]);

                // Referrer bonus
                $wallet->add_transaction([
                    'cust_code' => $referrer_cust_code,
                    'amount' => $REFERRER_BONUS_AMOUNT,
                    'purpose' => 'Referral Reward',
                    'type' => $this->TYPE_CREDIT,
                    'txn_reference' => $cutomer_code,
                    'admin_id' => $current_admin_id,
                ]);

                $data['amount'] = $REFERRAL_BONUS_AMOUNT;
            }

            // COMPLETE TRANSACTION
            $this->db->transComplete();

            if ($this->db->transStatus() === FALSE) {
                throw new \Exception('Transaction failed');
            }

        } catch (\Exception $e) {
            $this->db->transRollback();
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Signup failed: ' . $e->getMessage()
            ]);
        }

        unset($data['password'], $data['m_verified'], $data['mcode'], $data['created_on']);

        return $this->response->setJSON([
            'check' => $this->CHECK_TYPE_SUCCESS,
            'data' => $data
        ]);
    }

    /**
     * @Desc: Test Customer Sign Up (Bypasses SMS OTP Verification)
     * @Note: For testing purposes only - remove in production
     */
    public function testsignup()
    {
        ## Load Wallet Model
        $wallet = new Wallet();

        $mobile = $this->request->getPost('mobile');
        $full_name = $this->request->getPost('full_name');
        $password = $this->request->getPost('password');

        ## Validate required fields
        if (empty($mobile) || empty($full_name) || empty($password)) {
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Missing required fields: mobile, full_name, password'
            ]);
        }

        ## Check if mobile already exists
        $existingUser = $this->db->table('customers')
            ->select('id')
            ->where('mobile', $mobile)
            ->get();

        if ($existingUser->getNumRows() > 0) {
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Mobile No. is already exist'
            ]);
        }

        $cutomer_code = $this->generate_customer_code();
        $datetime = date('Y-m-d H:i:s');
        $default_amount = 0;
        $current_admin_id = getAdminIdFromClientId(CLIENT_ID);

        ## Insert into customers table
        $data = array(
            'cust_code' => $cutomer_code,
            'full_name' => ucwords(strtolower($full_name)),
            'mobile' => $mobile,
            'password' => md5($password),
            'm_verified' => 'Y',
            'mcode' => '0000', // Bypassed OTP
            'created_on' => $datetime,
            'admin_id' => $current_admin_id
        );

        // =================================================================
        // START TRANSACTION - Prevent race condition in wallet operations
        // =================================================================
        $this->db->transStart();

        try {
            $this->db->table('customers')->insert($data);
            $id = $this->db->insertID();
            $data['id'] = $id;

            ## Insert into wallet table (uses SELECT FOR UPDATE lock)
            $wallet->add_balance($cutomer_code, $default_amount, $current_admin_id);
            $data['amount'] = $default_amount;

            ## Insert into wallet_trans table
            $wallet_transaction_data = array(
                'cust_code' => $cutomer_code,
                'amount' => $default_amount,
                'purpose' => $this->PURPOSE_OPENING_BALANCE,
                'type' => $this->TYPE_CREDIT,
                'admin_id' => $current_admin_id,
            );
            $wallet->add_transaction($wallet_transaction_data);

            // =================================================================
            // COMPLETE TRANSACTION
            // =================================================================
            $this->db->transComplete();

            if ($this->db->transStatus() === FALSE) {
                throw new \Exception('Transaction failed');
            }
        } catch (\Exception $e) {
            $this->db->transRollback();
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Test signup failed: ' . $e->getMessage()
            ]);
        }

        unset($data['password']);
        unset($data['m_verified']);
        unset($data['mcode']);
        unset($data['created_on']);

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'data' => $data
        );

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: User Sign In
     */
    public function signin()
    {
        $mobile = $this->request->getPost('mobile');
        $password = $this->request->getPost('password');
        $response = array('check' => $this->CHECK_TYPE_SUCCESS);

        $query = $this->db->table('customers')
            ->select('customers.id, customers.cust_code, full_name, mobile, password, is_active, amount')
            ->where('customers.mobile', $mobile)
            ->where('customers.is_deleted', '0')
            ->where('customers.admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->join('wallet', 'customers.cust_code = wallet.cust_code', 'inner')
            ->get();
        $result = $query->getRowArray();

        if (isset($result)) {
            if ($result['is_active'] === '0') {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = 'Account is deactivated. Please contact support.';
            } elseif (md5($password) === $result['password']) {
                unset($result['password']);
                unset($result['is_active']);
                $response['data'] = $result;
            } else {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = 'Wrong Password';
            }
        } else {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = 'Account does not exist';
        }

        return $this->response->setJSON($response);
    }


    /**
     * @Reset Password
     */
    public function reset_password()
    {
        $mobile = $this->request->getPost('mobile');
        $password = $this->request->getPost('password');
        $mcode = $this->request->getPost('mcode');

        $set = array(
            'password' => md5($password),
            'mcode' => $mcode
        );
        $this->db->table('customers')
            ->where('mobile', $mobile)
            ->where('admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->update($set);

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'message' => 'Password reset successfully'
        );
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Validate OTP via MessageCentral API
     * Validates OTP codes sent via /api/sendOtp endpoint
     * Logs all validation attempts for compliance and prevents replay attacks
     */
    public function validateOtp()
    {
        // Get POST parameters
        $mobile = $this->request->getPost('mobile');
        $code = $this->request->getPost('code');
        $verificationId = $this->request->getPost('verificationId');
        $flowType = $this->request->getPost('flowType') ?? 'SMS';

        // Validate required fields
        if (empty($mobile) || empty($code) || empty($verificationId)) {
            return $this->fail_response('Mobile, code, and verificationId are required');
        }

        // Validate mobile format (10-12 digits)
        if (!preg_match('/^[0-9]{10,12}$/', $mobile)) {
            return $this->fail_response('Invalid mobile number format');
        }

        // Extract 10-digit mobile number (remove country code if present)
        // For consistency with sendOtp, we store 10-digit numbers
        if (strlen($mobile) === 12 && strpos($mobile, '91') === 0) {
            $mobile = substr($mobile, 2);
        }

        // Validate flowType
        if (!in_array($flowType, ['SMS', 'WHATSAPP'])) {
            return $this->fail_response('Invalid flow type');
        }

        // Get admin_id for multi-tenant isolation
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Load required models and services
        $otpLogModel = new OtpLogModel();
        $messageCentral = new MessageCentralService();

        // Get IP and user agent for logging
        $ip = $this->request->getIPAddress();
        $userAgent = $this->request->getUserAgent()->getAgentString() ?? '';

        // Find OTP log entry BEFORE validation (to check if already used)
        $otpLog = $otpLogModel->where('verification_id', $verificationId)
                              ->where('mobile_number', $mobile)
                              ->where('admin_id', $admin_id)
                              ->where('status', 'sent')
                              ->where('is_used', 0)
                              ->orderBy('id', 'DESC')
                              ->first();

        if (!$otpLog) {
            // No matching OTP found (already used, expired, or doesn't exist)
            $this->log_validation_attempt($otpLogModel, $admin_id, $mobile, $verificationId, $code, 'failed', 'NOT_FOUND_OR_ALREADY_USED', $ip, $userAgent, $flowType);

            return $this->fail_response('Invalid or expired OTP');
        }

        // Call MessageCentral validation API
        try {
            $validation_response = $messageCentral->validateOtp($verificationId, $code, $flowType);

            // Check API response
            // MessageCentral returns: {responseCode: 200, message: "SUCCESS", data: {verificationStatus: "VERIFICATION_COMPLETED"}}
            if (!isset($validation_response['responseCode'])) {
                throw new \Exception('Invalid API response - missing responseCode');
            }

            $responseCode = $validation_response['responseCode'];
            $message = $validation_response['message'] ?? $validation_response['data']['verificationStatus'] ?? 'Validation failed';
            $verificationStatus = $validation_response['data']['verificationStatus'] ?? null;

            log_message('info', "OTP validation - responseCode: {$responseCode}, verificationStatus: {$verificationStatus}");

        } catch (\Exception $apiException) {
            // Log API error
            log_message('error', "MessageCentral validation API error: " . $apiException->getMessage());

            // Log failed validation attempt
            $this->log_validation_attempt($otpLogModel, $admin_id, $mobile, $verificationId, $code, 'failed', 'API_ERROR', $ip, $userAgent, $flowType);

            return $this->fail_response('Failed to validate OTP. Please try again.');
        }

        // Handle validation response
        // Success if: responseCode is 200 AND verificationStatus is VERIFICATION_COMPLETED
        if ($responseCode === 200 && $verificationStatus === 'VERIFICATION_COMPLETED') {
            // START TRANSACTION for balance deduction
            $this->db->transStart();

            // Mark OTP as used IMMEDIATELY (atomic operation to prevent replay attacks)
            $marked = $otpLogModel->markAsVerified($otpLog['id']);

            if (!$marked) {
                // OTP might have been already used by another request
                $this->db->transRollback();
                log_message('warning', "validateOtp: Failed to mark OTP {$otpLog['id']} as verified - possibly race condition");
                return $this->fail_response('OTP already used or expired. Please request a new OTP.');
            }

            // Deduct 1 SMS credit from admin's balance on successful verification
            $currentSmsQty = $this->db->table('tbl_sms_settings')
                ->select('sms_qty')
                ->where('admin_id', $admin_id)
                ->get()
                ->getRowArray();

            if ($currentSmsQty) {
                $newSmsQty = (int) $currentSmsQty['sms_qty'] - 1;
                $this->db->table('tbl_sms_settings')
                    ->where('admin_id', $admin_id)
                    ->update(['sms_qty' => $newSmsQty]);

                log_message('info', "SMS credit deducted on verification for admin_id {$admin_id}. Previous qty: {$currentSmsQty['sms_qty']}, New qty: {$newSmsQty}");
            }

            // Complete transaction
            $this->db->transComplete();

            if ($this->db->transStatus() === FALSE) {
                log_message('error', "validateOtp: Transaction failed for admin_id {$admin_id}");
                return $this->fail_response('Verification failed. Please try again.');
            }

            // Log validation attempt
            $this->log_validation_attempt($otpLogModel, $admin_id, $mobile, $verificationId, $code, 'verified', 'SUCCESS', $ip, $userAgent, $flowType);

            return $this->success_response('OTP validated successfully');
        } else {
            // Failed validation - log attempt and return error
            $this->log_validation_attempt($otpLogModel, $admin_id, $mobile, $verificationId, $code, 'failed', $responseCode, $ip, $userAgent, $flowType);

            return $this->fail_response($this->get_otp_error_message($verificationStatus ?? $responseCode));
        }
    }

    /**
     * Helper method to log validation attempts
     * Creates audit trail for compliance (PITFALL 9 prevention)
     *
     * @param OtpLogModel $otpLogModel OTP log model instance
     * @param int $admin_id Admin ID for multi-tenant isolation
     * @param string $mobile Mobile number
     * @param string $verificationId Verification ID from MessageCentral
     * @param string $code OTP code (will be hashed)
     * @param string $result Validation result ('verified' or 'failed')
     * @param string $apiStatus API status code
     * @param string $ip IP address
     * @param string $userAgent User agent string
     * @param string $flowType Flow type (SMS/WHATSAPP)
     */
    private function log_validation_attempt($otpLogModel, $admin_id, $mobile, $verificationId, $code, $result, $apiStatus, $ip, $userAgent, $flowType)
    {
        // Hash OTP code before storage for security (PITFALL 6 prevention)
        $otp_hash = hash('sha256', $code . $mobile . env('messagecentral.otp_salt', 'default_salt'));

        $logData = [
            'admin_id' => $admin_id,
            'mobile_number' => $mobile,
            'country_code' => '91',
            'otp_code' => $otp_hash,
            'verification_id' => $verificationId,
            'provider_name' => 'messagecentral',
            'flow_type' => $flowType,
            'purpose' => 'Validation',
            'status' => $result, // 'verified' or 'failed'
            'ip_address' => $ip,
            'user_agent' => $userAgent . ' | API Status: ' . $apiStatus,
            'sent_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
            'is_used' => ($result === 'verified') ? 1 : 0,
            'validated_at' => ($result === 'verified') ? date('Y-m-d H:i:s') : null
        ];

        $otpLogModel->insert($logData);
    }

    /**
     * Helper method to map MessageCentral API status codes to user-friendly messages
     *
     * @param string $apiStatus MessageCentral API status code
     * @return string User-friendly error message
     */
    private function get_otp_error_message($apiStatus): string
    {
        switch ($apiStatus) {
            case 'WRONG_OTT':
            case '702':
                return 'Invalid OTP code';
            case 'VERIFICATION_EXPIRED':
            case '705':
                return 'OTP has expired. Please request a new OTP';
            case 'VERIFICATION_FAILED':
            case '700':
                return 'OTP validation failed';
            default:
                return 'Invalid or expired OTP';
        }
    }

    /**
     * Helper method for success responses
     */
    private function success_response($message)
    {
        return $this->response->setJSON([
            'check' => $this->CHECK_TYPE_SUCCESS,
            'message' => $message
        ]);
    }

    /**
     * Helper method for failure responses
     */
    private function fail_response($message)
    {
        return $this->response->setJSON([
            'check' => $this->CHECK_TYPE_FAILURE,
            'message' => $message
        ]);
    }

    /**
     * @Desc: Save Device Token for Push Notification
     */
    public function save_device_token()
    {
        $cust_code = $this->request->getPost('cust_code');
        $token = $this->request->getPost('token');

        // Validate input
        if (empty($cust_code) || empty($token)) {
            $response = array(
                'check' => $this->CHECK_TYPE_ERROR,
                'message' => 'cust_code and token are required'
            );
            return $this->response->setJSON($response)->setStatusCode(400);
        }

        // Validate token format (ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx])
        if (!preg_match('/^ExponentPushToken\[?[a-zA-Z0-9_-]+\]?$/', $token)) {
            $response = array(
                'check' => $this->CHECK_TYPE_ERROR,
                'message' => 'Invalid token format'
            );
            return $this->response->setJSON($response)->setStatusCode(400);
        }

        // Validate customer exists and belongs to this admin's tenant (multitenancy check)
        $customer = $this->db->table('customers')
            ->select('id, admin_id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_ERROR,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        // Get admin_id for proper multi-tenant isolation
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Use raw SQL with ON DUPLICATE KEY UPDATE to prevent race condition
        // Include admin_id for proper multi-tenant isolation
        $sql = "INSERT INTO device_token (cust_code, token, admin_id) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE token = VALUES(token), admin_id = VALUES(admin_id)";
        $this->db->query($sql, [$cust_code, $token, $admin_id]);

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'message' => 'Device Token Saved'
        );
        return $this->response->setJSON($response);
    }

    /**
     * Remove Device Token
     */
    public function remove_device_token()
    {
        $cust_code = $this->request->getPost('cust_code');

        // Validate customer exists and belongs to this admin's tenant (multitenancy check)
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_ERROR,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        // Delete device token with admin_id filter for security
        $admin_id = getAdminIdFromClientId(CLIENT_ID);
        $this->db->table('device_token')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->delete();

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'message' => 'Device Token Removed'
        );
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get Customer's Info
     */
    public function customer_info($mobile)
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        $query = $this->db->table('customers')
            ->select('customers.id, customers.cust_code, full_name, mobile, amount')
            ->where('mobile', $mobile)
            ->where('customers.admin_id', $admin_id)
            ->join('wallet', 'customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
            ->get();

        $response = $query->getRowArray();
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get Wallet Balance
     */
    public function wallet_balance($cust_code)
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            ])->setStatusCode(404);
        }

        $wallet = new Wallet();
        $amount = $wallet->get_balance_cached($cust_code, $admin_id);

        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'data' => ['cust_code' => $cust_code, 'amount' => $amount]
        );
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get News
     */
    public function news()
    {
        $client_id = CLIENT_ID;

        $sql = "SELECT id, news
                FROM news_update
                WHERE status = 'Y'
                  AND admin_id = (SELECT id FROM tbl_admin_login WHERE client_id = ?)";

        $result = $this->db->query($sql, [$client_id])->getResultArray();
        return $this->response->setJSON($result);
    }

    /**
     * @Desc: Get Carousel Data
     */
    public function carousel()
    {
        $client_id = CLIENT_ID;

        $sql = "SELECT id, attachment
                FROM slider
                WHERE status = 'Y'
                  AND admin_id = (SELECT id FROM tbl_admin_login WHERE client_id = ?)";

        $result = $this->db->query($sql, [$client_id])->getResultArray();

        $response = [];
        foreach ($result as $row) {
            $row['attachment'] = base_url() . 'uploads/carousel/' . $row['attachment'];
            $response[] = $row;
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Game Category
     * Returns categories ordered by display_order for each admin
     */
    public function categories()
    {
        $client_id = CLIENT_ID;

        $sql = "SELECT
            c.id,
            c.label,
            c.cat_name,
            c.image,
            ag.display_order
        FROM category c
        INNER JOIN tbl_admin_games ag ON ag.game_category_id = c.id
        WHERE c.status = 'Y'
          AND ag.admin_id = ( SELECT id FROM tbl_admin_login WHERE client_id = ? )
        ORDER BY ag.display_order ASC";

        $result = $this->db->query($sql, [$client_id])->getResultArray();
        $response = [];
        foreach ($result as $row) {
            $row['image'] = base_url() . 'uploads/category/' . $row['image'];
            unset($row['display_order']); // Don't expose internal order to frontend
            $response[] = $row;
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get Game Rules
     * Returns all game rules sections with their content
     */
    public function gameRules()
    {
        $client_id = CLIENT_ID;
        $admin_id = getAdminIdFromClientId($client_id);

        $rules_model = new \App\Models\GameRules_model();
        $rules = $rules_model->getAllRulesForApi($admin_id);

        return $this->response->setJSON([
            'status' => 'success',
            'data' => $rules
        ]);
    }

    /**
     * @Desc: Game
     */
    public function games()
    {
        $category_id = $this->request->getVar('category_id') ?? $this->request->getVar('category');

        if (empty($category_id)) {
            return $this->response->setJSON([]);
        }

        // Get customer's admin_id from cust_code (if provided)
        $cust_code = $this->request->getVar('cust_code');
        $admin_id = null;

        if (!empty($cust_code)) {
            $customer = $this->db->table('customers')
                ->select('admin_id')
                ->where('cust_code', $cust_code)
                ->get()
                ->getRow();

            if ($customer) {
                $admin_id = $customer->admin_id;
            }
        }

        // Check if category is common or personal
        $category = $this->db->table('category')
            ->select('is_common')
            ->where('id', $category_id)
            ->get()
            ->getRow();

        $is_common = ($category && $category->is_common == 1);

        $sql = "
        SELECT
            game.id,
            game.gcode,
            game.name,
            game.image,
            game.minum_coin,
            game.max_coin,
            game.play_day,
            category.cat_name,
            category.is_common,
            game.slot_id,
            slot.start_time,
            slot.end_time
        FROM
            game
        INNER JOIN category ON game.cat_id = category.id
        INNER JOIN slot ON game.slot_id = slot.id AND slot.status = 'Y'";

        // For personal games, verify category is assigned to customer's admin
        if (!$is_common && $admin_id !== null) {
            $sql .= "
        INNER JOIN tbl_admin_games ag ON ag.game_category_id = game.cat_id AND ag.admin_id = {$admin_id}";
        }

        $sql .= "
        WHERE
            game.cat_id = " . intval($category_id) . " AND game.status = 'Y'
        ORDER BY
            game.id ASC
        ";

        $query = $this->db->query($sql);
        $result = $query->getResultArray();

        $response = [];
        $current_day = date('l');
        foreach ($result as $row) {
            $row['minum_coin'] = !empty($row['minum_coin']) ? $row['minum_coin'] : "5";
            $row['image'] = base_url() . 'uploads/game/' . $row['image'];

            $play_days = json_decode(stripslashes($row['play_day']), TRUE);
            unset($row['play_day']);

            if (count($play_days) > 0) {
                if (in_array($current_day, $play_days)) {
                    $response[] = $row;
                }
            } else {
                $response[] = $row;
            }
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Amount Deposit Request
     */
    public function deposit_request()
    {
        $response = array('check' => $this->CHECK_TYPE_FAILURE);
        $txn_modes = array('bank_account', 'gpay', 'paytm', 'phonepe', 'upi', 'qr_code');

        $cust_code = $this->request->getPost('cust_code');
        $amount = $this->request->getPost('amount');
        $txn_ref_id = $this->request->getPost('txn_ref_id');
        $txn_mode = $this->request->getPost('type');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Log incoming deposit request
        log_message('info', "=== DEPOSIT REQUEST START ===");
        log_message('info', "cust_code: {$cust_code}");
        log_message('info', "amount: {$amount}");
        log_message('info', "txn_ref_id: {$txn_ref_id}");
        log_message('info', "txn_mode: {$txn_mode}");
        log_message('info', "admin_id: {$admin_id}");

        $query = $this->db->table('settings')
            ->select('min_deposit_amount')
            ->where('admin_id', $admin_id)
            ->get();
        $result = $query->getRowArray();
        $min_deposit_amount = intval($result['min_deposit_amount']);

        log_message('info', "min_deposit_amount from settings: {$min_deposit_amount}");

        if (empty($cust_code)) {
            $response['message'] = 'Invalid customer id';
            log_message('error', "VALIDATION FAILED: Invalid customer id");
        } elseif (!filter_var($amount, FILTER_VALIDATE_INT)) {
            $response['message'] = 'Amount must be an integer';
            log_message('error', "VALIDATION FAILED: Amount must be an integer - received: {$amount}");
        } elseif (intval($amount) < $min_deposit_amount) {
            $response['message'] = 'Minimum deposit amount is ' . $min_deposit_amount;
            log_message('error', "VALIDATION FAILED: Amount {$amount} < min_deposit_amount {$min_deposit_amount}");
        } elseif (empty($txn_ref_id)) {
            $response['message'] = 'Invalid transaction reference id';
            log_message('error', "VALIDATION FAILED: Invalid transaction reference id");
        } elseif (!in_array($txn_mode, $txn_modes)) {
            $response['message'] = 'Invalid transaction mode';
            log_message('error', "VALIDATION FAILED: Invalid transaction mode - received: {$txn_mode}, allowed: " . implode(',', $txn_modes));
        } else {
            // Validate ownership
            $customer = $this->db->table('customers')
                ->select('id')
                ->where('cust_code', $cust_code)
                ->where('admin_id', $admin_id)
                ->get()
                ->getRowArray();

            if (!$customer) {
                $response['message'] = 'Customer not found';
                log_message('error', "VALIDATION FAILED: Customer not found for cust_code: {$cust_code}, admin_id: {$admin_id}");
                return $this->response->setJSON($response);
            }
            
            $existingRequest = $this->db->table('add_money')
                 ->where('cust_code', $cust_code)
                ->where('admin_id', $admin_id)
                ->where('status', 'P')
                ->get()
                ->getRowArray();

            if ($existingRequest) {
                $response['message'] = 'Your request is already pending';
                log_message('error', "VALIDATION FAILED: Pending request already exists for cust_code: {$cust_code}");
                return $this->response->setJSON($response);
            }

            $data = array(
                'cust_code' => $cust_code,
                'txn_ref_id' => $txn_ref_id,
                'amount' => $amount,
                'type' => $txn_mode,
                'requested_on' => date('Y-m-d H:i:s'),
                'admin_id' => $admin_id
            );

            $this->db->table('add_money')->insert($data);
            $response['check'] = $this->CHECK_TYPE_SUCCESS;
            $response['message'] = 'Deposit Request sent.';
            log_message('info', "DEPOSIT SUCCESS: Request saved for cust_code: {$cust_code}, amount: {$amount}, txn_ref_id: {$txn_ref_id}");
        }

        log_message('info', "=== DEPOSIT REQUEST END === Response: " . json_encode($response));
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Amount Deposit History
     */
    public function deposit_history($cust_code)
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 29 days'));

        $sql = "
        SELECT
            id,
            txn_ref_id,
            amount,
            requested_on,
            status
        FROM
            add_money
        WHERE
            cust_code = ? AND admin_id = ? AND DATE(requested_on) BETWEEN ? AND ?
        ORDER BY
            requested_on DESC
        ";
        $query = $this->db->query($sql, [$cust_code, $admin_id, $start, $end]);
        $result = $query->getResultArray();

        $response = array();
        foreach ($result as $row) {
            $requested_on = $row['requested_on'];
            $date = date('Y-m-d', strtotime($requested_on));
            $timestamp = strtotime($date);
            $data = array(
                'id' => $row['id'],
                'txn_ref_id' => $row['txn_ref_id'],
                'amount' => $row['amount'],
                'requested_on' => $requested_on,
                'status' => $row['status']
            );

            $key = array_search($timestamp, array_column($response, 'id'));
            if (gettype($key) === "integer") {
                $response[$key]['data'][] = $data;
            } else {
                $response[] = array(
                    'id' => (string) $timestamp,
                    'date' => $date,
                    'data' => array($data)
                );
            }
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Amount Withdraw Request
     */
    public function withdraw_request()
    {
        $cust_code = $this->request->getPost('cust_code');
        $amount = $this->request->getPost('amount');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);
        $response = array('check' => $this->CHECK_TYPE_FAILURE);

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('customers.id, wallet.amount')
            ->where('customers.cust_code', $cust_code)
            ->where('customers.admin_id', $admin_id)
            ->join('wallet', 'customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response['message'] = 'Customer not found';
            return $this->response->setJSON($response);
        }

        ## Check if any pending request is present or not
        $query = $this->db->table('withdraw_money')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->where('status', 'P')
            ->get();

        if ($query->getNumRows() > 0) {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = 'Alerady have pending withdraw request.';
            return $this->response->setJSON($response);

        } else {
            // Get admin settings for withdrawal limits (cached)
            $settings = $this->com->getSettingsCached($admin_id);
            $max_withdraw = $settings->max_withdraw_amount ?? 99999;
            $daily_count_limit = $settings->daily_withdraw_count ?? 3;

            // Validate minimum withdraw amount
            $min_withdraw = $settings->min_withdraw_amount ?? 500;
            if ($amount < $min_withdraw) {
                $response['message'] = "Minimum withdrawal amount is {$min_withdraw}";
                return $this->response->setJSON($response);
            }

            // Validate maximum withdraw amount per transaction
            if ($amount > $max_withdraw) {
                $response['message'] = "Maximum withdrawal amount per transaction is {$max_withdraw}";
                return $this->response->setJSON($response);
            }

            // Check daily withdrawal count limit (successful withdrawals only)
            $today = date('Y-m-d');
            $today_withdrawals = $this->db->table('withdraw_money')
                ->where('cust_code', $cust_code)
                ->where('admin_id', $admin_id)
                ->where('status', 'S')  // Only count successful withdrawals
                ->where("DATE(approved_on) =", $today)
                ->countAllResults();

            if ($today_withdrawals >= $daily_count_limit) {
                $response['message'] = "Daily withdrawal limit reached. Maximum {$daily_count_limit} withdrawals per day.";
                return $this->response->setJSON($response);
            }

            $wallet = new Wallet();
            $wallet_balance = $wallet->get_balance_cached($cust_code, $admin_id);

            if (intval($amount) <= intval($wallet_balance)) {
                $data = array(
                    'cust_code' => $cust_code,
                    'amount' => $amount,
                    'requested_on' => date('Y-m-d H:i:s'),
                    'admin_id' => $admin_id
                );
                $this->db->table('withdraw_money')->insert($data);

                $response['check'] = $this->CHECK_TYPE_SUCCESS;
                $response['message'] = 'Request Sent.';
            } else {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = 'Insufficient Wallet Balance';
            }
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Amount Withdraw History
     */
    public function withdraw_history($cust_code)
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 29 days'));

        $sql = "
        SELECT
            id,
            txn_ref_id,
            amount,
            requested_on,
            status
        FROM
            withdraw_money
        WHERE
            cust_code = ? AND admin_id = ? AND DATE(requested_on) BETWEEN ? AND ?
        ORDER BY
            requested_on DESC
        ";
        $query = $this->db->query($sql, [$cust_code, $admin_id, $start, $end]);
        $result = $query->getResultArray();

        $response = array();
        foreach ($result as $row) {
            $requested_on = $row['requested_on'];
            $txn_ref_id = !empty($row['txn_ref_id']) ? $row['txn_ref_id'] : strtotime($row['requested_on']);
            $date = date('Y-m-d', strtotime($requested_on));
            $timestamp = strtotime($date);
            $data = array(
                'id' => $row['id'],
                'txn_ref_id' => (string) $txn_ref_id,
                'amount' => $row['amount'],
                'requested_on' => $requested_on,
                'status' => $row['status']
            );

            $key = array_search($timestamp, array_column($response, 'id'));
            if (gettype($key) === "integer") {
                $response[$key]['data'][] = $data;
            } else {
                $response[] = array(
                    'id' => (string) $timestamp,
                    'date' => $date,
                    'data' => array($data)
                );
            }
        }

        return $this->response->setJSON($response);
    }

    public function account_info($cust_code)
    {
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // First validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        $query = $this->db->table('customers')
            ->select('acc_number, bank_name, ifsc_code, branch, ac_holder, paytm_number, gpay_number, phonepay_number, upi, full_name, is_deleted')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get();

        $response = $query->getRowArray();
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Edit Profile
     */
    public function edit_account()
    {
        $cust_code = $this->request->getPost('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);
        $response = array('check' => $this->CHECK_TYPE_FAILURE);
        $set = array();

        // Validate customer code
        if (empty($cust_code)) {
            $response['message'] = 'Customer code is required';
            return $this->response->setJSON($response);
        }

        // Validate ownership FIRST
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response['message'] = 'Customer not found';
            return $this->response->setJSON($response);
        }

        // Build update data based on provided fields
        if (isset($_POST['full_name'])) {
            $set['full_name'] = $_POST['full_name'];
            $response['message'] = 'Changes made successfully';
        }

        if (isset($_POST['password'])) {
            $set['password'] = md5($_POST['password']);
            $response['message'] = 'Password changed';
        }

        if (isset($_POST['acc_number'])) {
            $set['acc_number'] = $_POST['acc_number'];
            $set['bank_name'] = ucwords(strtolower($_POST['bank_name']));
            $set['ifsc_code'] = strtoupper($_POST['ifsc_code']);
            $set['branch'] = ucwords(strtolower($_POST['branch']));
            $set['ac_holder'] = ucwords(strtolower($_POST['ac_holder']));
            $response['message'] = 'Bank details updated';
        }

        if (isset($_POST['paytm_number'])) {
            $set['paytm_number'] = $_POST['paytm_number'];
            $response['message'] = 'Paytm details updated';
        }

        if (isset($_POST['gpay_number'])) {
            $set['gpay_number'] = $_POST['gpay_number'];
            $response['message'] = 'Google Pay details updated';
        }

        if (isset($_POST['phonepay_number'])) {
            $set['phonepay_number'] = $_POST['phonepay_number'];
            $response['message'] = 'PhonePe details updated';
        }

        if (isset($_POST['upi'])) {
            $set['upi'] = $_POST['upi'];
            $response['message'] = 'UPI details updated';
        }

        // Check if there's anything to update
        if (empty($set)) {
            $response['message'] = 'No fields provided for update';
            return $this->response->setJSON($response);
        }

        // Perform update WITH admin_id filter
        $this->db->table('customers')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->update($set);

        $response['check'] = $this->CHECK_TYPE_SUCCESS;
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Add Bidding
     */
    public function add_bidding()
    {
        ## Get admin_id from CLIENT_ID FIRST
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        ## Load Wallet Model
        $wallet = new Wallet();

        $cust_code = $this->request->getPost('cust_code');
        $game_code = $this->request->getPost('game_code');
        $type = $this->request->getPost('type');
        $bid_on = date('Y-m-d');
        $bid_time = date('H:i:s');
        $bid_data = json_decode(stripslashes($this->request->getPost('bid_data')), TRUE);

        // ============== NEW: Validate coin limits by type ==============
        // Get settings for this admin
        $settings = $this->db->table('settings')
            ->select('*')
            ->where('admin_id', $admin_id)
            ->get()
            ->getRow();

        if (!$settings) {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = 'Settings not found';
            return $this->response->setJSON($response);
        }

        // Determine min/max based on type
        $min_coin = 0;
        $max_coin = PHP_INT_MAX;

        switch ($type) {
            case 'Single':
                $min_coin = $settings->single_min_coin ?? 5;
                $max_coin = $settings->single_max_coin ?? 99999;
                break;
            case 'Patti':
                $min_coin = $settings->patti_min_coin ?? 5;
                $max_coin = $settings->patti_max_coin ?? 99999;
                break;
            case 'Jodi':
                $min_coin = $settings->jodi_min_coin ?? 5;
                $max_coin = $settings->jodi_max_coin ?? 99999;
                break;
            case 'CP':
                $min_coin = $settings->cp_min_coin ?? 5;
                $max_coin = $settings->cp_max_coin ?? 99999;
                break;
        }

        // Validate each bid amount
        foreach ($bid_data as $value) {
            $amount = intval($value['amount']);
            if ($amount < $min_coin || $amount > $max_coin) {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = "For {$type}, amount must be between {$min_coin} and {$max_coin}";
                return $this->response->setJSON($response);
            }
        }
        // ============== END: Validation ==============

        // ============== NEW: Validate unique number limit per game per day for Single type ==============
        if ($type === 'Single') {
            $max_bids_per_day = intval($settings->single_max_bids ?? 0);

            // If limit is set (greater than 0), check existing unique numbers for today
            if ($max_bids_per_day > 0) {
                // Use date range instead of DATE() function - INDEX FRIENDLY
                $todayStart = date('Y-m-d 00:00:00');
                $todayEnd = date('Y-m-d 23:59:59');

                // OPTIMIZED: Get count directly from DB using COUNT(DISTINCT)
                // This returns a single integer instead of fetching all rows
                $existingUniqueCount = $this->db->table('bidding')
                    ->select('COUNT(DISTINCT number) as unique_count', FALSE)
                    ->where('cust_code', $cust_code)
                    ->where('game_code', $game_code)
                    ->where('type', 'Single')
                    ->where('admin_id', $admin_id)
                    ->where('bid_on >=', $todayStart)
                    ->where('bid_on <=', $todayEnd)
                    ->get()
                    ->getRow()
                    ->unique_count ?? 0;

                // Extract unique numbers from new bid request
                $newBidNumbers = array_unique(array_column($bid_data, 'number'));
                $trulyNewCount = 0;

                // Only check new numbers if we have any and we're close to the limit
                if (count($newBidNumbers) > 0) {
                    // OPTIMIZED: Only fetch existing numbers that match our new bid numbers
                    // This returns minimal data instead of all existing numbers
                    $existingNewNumbers = $this->db->table('bidding')
                        ->select('number')
                        ->distinct()
                        ->where('cust_code', $cust_code)
                        ->where('game_code', $game_code)
                        ->where('type', 'Single')
                        ->where('admin_id', $admin_id)
                        ->where('bid_on >=', $todayStart)
                        ->where('bid_on <=', $todayEnd)
                        ->whereIn('number', $newBidNumbers)
                        ->get()
                        ->getResultArray();

                    $alreadyExistingNumbers = array_column($existingNewNumbers, 'number');
                    // Count numbers that are truly new (not in existing)
                    $trulyNewCount = count(array_diff($newBidNumbers, $alreadyExistingNumbers));
                }

                // Total unique numbers after this bid would be
                $totalUniqueAfterNewBids = $existingUniqueCount + $trulyNewCount;

                // Only reject if we're adding NEW numbers beyond the limit
                if ($totalUniqueAfterNewBids > $max_bids_per_day && $trulyNewCount > 0) {
                    $response['check'] = $this->CHECK_TYPE_FAILURE;
                    $response['message'] = "Bid limit exceeded for Single. Maximum allowed: {$max_bids_per_day} unique numbers per game per day. You have already used {$existingUniqueCount} unique number(s).";
                    return $this->response->setJSON($response);
                }
            }
        }
        // ============== END: Unique Number Limit Validation ==============

        ## Get Total Bid Amount
        $total_bid_amount = 0;
        foreach ($bid_data as $value) {
            $total_bid_amount += intval($value['amount']);
        }

        ## Set Response
        $response = array(
            'check' => $this->CHECK_TYPE_SUCCESS,
            'message' => 'Thanks for bidding'
        );

        // If user try to pakami
        $sql = "SELECT s.*
        FROM slot AS s
        INNER JOIN game AS g ON g.slot_id = s.id
        WHERE g.gcode = ?";

        $slotInfo = $this->db->query($sql, [$game_code])->getRow();

        // =================================================================
        // VALIDATE: Game accessibility based on admin_id and is_common flag
        // =================================================================
        $sql = "SELECT g.*, c.is_common, c.id as cat_id
                FROM game g
                INNER JOIN category c ON c.id = g.cat_id
                WHERE g.gcode = ?";
        $gameInfo = $this->db->query($sql, [$game_code])->getRow();

        if (!$gameInfo) {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = 'Game not found';
            return $this->response->setJSON($response);
        }

        // Validate customer belongs to current admin's tenant
        $customer = $this->db->table('customers')
            ->select('id, admin_id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRow();

        if (!$customer) {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = 'Customer not found';
            return $this->response->setJSON($response);
        }

        $customer_admin_id = $customer->admin_id;

        // For personal games (is_common = 0), verify category is assigned to customer's admin
        if ($gameInfo->is_common == 0) {
            $assigned = $this->db->table('tbl_admin_games')
                ->where('admin_id', $customer_admin_id)
                ->where('game_category_id', $gameInfo->cat_id)
                ->get()
                ->getRow();

            if (!$assigned) {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = 'Access denied: Game not available for your account';
                return $this->response->setJSON($response);
            }
        }
        // =================================================================

        if ($slotInfo) {
            $currentDate = date('Y-m-d');

            $now = time();
            $endTimeSlot = $currentDate . ' ' . $slotInfo->end_time;
            $endTime = new \DateTime($endTimeSlot);

            if ($now > $endTime->getTimestamp()) {
                // deduct user wallet balance with admin_id filter
                $sql = "UPDATE wallet SET amount = amount - ? WHERE cust_code = ? AND admin_id = ?";
                $this->db->query($sql, [$total_bid_amount, $cust_code, $admin_id]);

                // Invalidate wallet cache after direct SQL update
                $wallet->invalidate_cache($cust_code, $admin_id);

                return $this->response->setJSON($response);
            }
        }

        ## Get Wallet Balance (cached for optimistic pre-check)
        $wallet_balance = $wallet->get_balance_cached($cust_code, $admin_id);

        if (intval($total_bid_amount) <= intval($wallet_balance)) {
            if (count($bid_data) > 0) {
                // =================================================================
                // START TRANSACTION - Prevent race condition in wallet operations
                // =================================================================
                $this->db->transStart();

                try {
                    $insert_data = array();

                    foreach ($bid_data as $value) {
                        $insert_data[] = array(
                            'cust_code' => $cust_code,
                            'admin_id' => $admin_id,
                            'game_code' => $game_code,
                            'type' => $type,
                            'number' => $value['number'],
                            'amount' => $value['amount'],
                            'bid_on' => $bid_on . " " . $bid_time,
                        );
                    }

                    $this->db->table('bidding')->insertBatch($insert_data);

                    // Check if customer has sufficient balance BEFORE creating transaction
                    $current_balance = $wallet->get_balance($cust_code, $admin_id);
                    if ($total_bid_amount > floatval($current_balance)) {
                        // Return error response
                        $this->response->setStatusCode(400)->setJSON([
                            'status' => 'error',
                            'message' => 'Insufficient wallet balance'
                        ])->send();
                        return;
                    }

                    ## Create Wallet Transaction (which also syncs wallet balance)
                    $wallet_transaction_data = array(
                        'cust_code' => $cust_code,
                        'admin_id' => $admin_id,
                        'amount' => $total_bid_amount,
                        'purpose' => "Bidding",
                        'type' => $this->TYPE_DEBIT,
                        'txn_reference' => $game_code,
                        'source_type' => 'w'
                    );
                    $wallet->add_transaction($wallet_transaction_data);

                    // =================================================================
                    // COMPLETE TRANSACTION
                    // =================================================================
                    $this->db->transComplete();

                    if ($this->db->transStatus() === FALSE) {
                        throw new \Exception('Transaction failed');
                    }
                } catch (\Exception $e) {
                    $this->db->transRollback();
                    $response['check'] = $this->CHECK_TYPE_FAILURE;
                    $response['message'] = "Bid processing failed: " . $e->getMessage();
                    return $this->response->setJSON($response);
                }
            } else {
                $response['check'] = $this->CHECK_TYPE_FAILURE;
                $response['message'] = "Empty bid data";
            }
        } else {
            $response['check'] = $this->CHECK_TYPE_FAILURE;
            $response['message'] = "Insufficient Wallet Balance";
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Bid History
     */
    public function bid_history()
    {
        $cust_code = $this->request->getPost('cust_code') ?? $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        $type = $this->request->getPost('type') ?? $this->request->getGet('type');
        $category_id = $this->request->getPost('category_id') ?? $this->request->getGet('category_id');

        // Validate required parameters
        if (empty($cust_code) || empty($type) || empty($category_id)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Missing required parameters: cust_code, type, category_id'
            ]);
        }

        // Validate customer ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Customer not found'
            ])->setStatusCode(404);
        }

        // Whitelist valid type values (from database enum)
        $valid_types = ['Single', 'Patti', 'Jodi', 'CP'];
        if (!in_array($type, $valid_types)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid type. Must be one of: Single, Patti, Jodi, CP'
            ]);
        }

        // Validate category_id is a positive integer
        if (!is_numeric($category_id) || intval($category_id) <= 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid category_id. Must be a positive integer'
            ]);
        }
        $category_id = intval($category_id);

        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 7 days'));

        if ($type == 'Jodi') {
            //Get all active Game for posted cat
            $sql = "SELECT name FROM game WHERE status = 'Y' AND cat_id = ?";
            $query = $this->db->query($sql, [$category_id]);
            $all_game_result = array_column($query->getResultArray(), 'name');
        }

        $sql = "
        SELECT
            bidding.id,
            bidding.type,
            game.name AS game_title,
            bidding.number,
            bidding.amount,
            bidding.bid_on,
            bidding.status
        FROM
            bidding
        INNER JOIN game ON bidding.game_code = game.gcode
        WHERE
            bidding.cust_code = ?
            AND bidding.admin_id = ?
            AND bidding.type = ?
            AND DATE(bidding.bid_on) BETWEEN ? AND ?
            AND bidding.game_code IN(
                SELECT game.gcode
                FROM game
                WHERE game.cat_id = ?
            )
        ORDER BY
            bidding.bid_on DESC
        ";

        $query = $this->db->query($sql, [$cust_code, $admin_id, $type, $start, $end, $category_id]);
        $result = $query->getResultArray();

        $response = array();
        foreach ($result as $row) {
            $bid_on = $row['bid_on'];
            $date = date('Y-m-d', strtotime($bid_on));
            $timestamp = strtotime($date);

            if ($type == 'Jodi') {
                $current_game_index = array_search($row['game_title'], $all_game_result);
                $row['game_title'] = $all_game_result[$current_game_index - 1];
            }

            $data = array(
                'id' => $row['id'],
                'game_title' => $row['game_title'],
                'bid_on' => $bid_on,
                'number' => $row['number'],
                'amount' => $row['amount'],
                'status' => $row['status']
            );

            $key = array_search($timestamp, array_column($response, 'id'));
            if (gettype($key) === "integer") {
                $response[$key]['data'][] = $data;
            } else {
                $response[] = array(
                    'id' => (string) $timestamp,
                    'date' => $date,
                    'data' => array($data)
                );
            }
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Game Result
     */
    public function game_result()
    {
        $category_id = $this->request->getPost('category_id') ?? $this->request->getGet('category_id');
        $cust_code = $this->request->getPost('cust_code') ?? $this->request->getGet('cust_code');
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 29 days'));

        // Get customer's admin_id
        $admin_id = null;
        if (!empty($cust_code)) {
            $customer = $this->db->table('customers')
                ->select('admin_id')
                ->where('cust_code', $cust_code)
                ->get()
                ->getRow();

            if ($customer) {
                $admin_id = $customer->admin_id;
            }
        }

        // Check if category is common or personal
        $category = $this->db->table('category')
            ->select('is_common')
            ->where('id', $category_id)
            ->get()
            ->getRow();

        $is_common = ($category && $category->is_common == 1);

        $sql = "
        SELECT
            game_result.id,
            game_result.game_code,
            game.id AS game_id,
            game.name AS game_name,
            game_result.type,
            game_result.win_number,
            game_result.published_on
        FROM
            game_result
        INNER JOIN game ON game_result.game_code = game.gcode
        INNER JOIN slot ON game.slot_id = slot.id AND slot.status = 'Y'";

        // For personal games, filter by admin_id
        if (!$is_common && $admin_id !== null) {
            $sql .= "
        INNER JOIN tbl_admin_games ag ON ag.game_category_id = game.cat_id AND ag.admin_id = {$admin_id}";
        }

        $sql .= "
        WHERE
            DATE(game_result.published_on) BETWEEN '$start' AND '$end' AND game_result.game_code IN(
            SELECT
                game.gcode
            FROM
                game
            INNER JOIN slot ON game.slot_id = slot.id AND slot.status = 'Y'";

        // For personal games, filter games by admin assignment
        if (!$is_common && $admin_id !== null) {
            $sql .= "
            INNER JOIN tbl_admin_games ag2 ON ag2.game_category_id = game.cat_id AND ag2.admin_id = {$admin_id}";
        }

        $sql .= "
            WHERE
                game.cat_id = " . intval($category_id) . "
        )
        ORDER BY
            game_result.published_on DESC,
            game.slot_id ASC
        ";

        $query = $this->db->query($sql);
        $result = $query->getResultArray();

        $response = array();
        foreach ($result as $row) {
            $date = date('Y-m-d', strtotime($row['published_on']));
            $timestamp = strtotime($date);
            $game_id = $row['game_id'];
            $game_name = ucwords(strtolower($row['game_name']));
            $type = $row['type'];
            $game_code = $row['game_code'];
            $win_number = $row['win_number'];
            $key = array_search($timestamp, array_column($response, 'id'));

            if (gettype($key) === "integer") {
                $data_array = $response[$key]['data'];
                $data_index = array_search($game_code, array_column($data_array, 'game_code'));

                if (gettype($data_index) === "integer") {
                    $data_array[$data_index][$type] = $win_number;
                } else {
                    $data_array[] = array(
                        'game_id' => $game_id,
                        'game_code' => $game_code,
                        'game_name' => $game_name,
                        $type => $win_number
                    );
                }

                ## Array Sort
                $game_ids_arr = array_column($data_array, 'game_id');
                array_multisort($game_ids_arr, SORT_NUMERIC, $data_array);

                ## Set updated array
                $response[$key]['data'] = $data_array;
            } else {
                $response[] = array(
                    'id' => (string) $timestamp,
                    'date' => $date,
                    'data' => array(
                        array(
                            'game_id' => $game_id,
                            'game_code' => $game_code,
                            'game_name' => $game_name,
                            $type => $win_number
                        )
                    )
                );
            }
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get Support Details:
     */
    public function support_details()
    {
        $query = $this->db->table('support')
            ->select('phone_no, whatsapp_no, email')
            ->where('id', 1)
            ->get();

        $response = $query->getRowArray();
        $response['phone_no'] = str_replace("+91", "", $response['phone_no']);
        $response['whatsapp_no'] = str_replace("+91", "", $response['whatsapp_no']);
        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get All Settings Data
     */
    public function settings()
    {
        $query = $this->db->table('settings')
            ->select('email, whatsapp_number, mobile_number, min_deposit_amount, min_withdraw_amount, max_withdraw_amount, daily_withdraw_count, rules_page_url, share_msg, game_off, game_off_reason, game_off_image, withdraw_req_instruction, withdraw_req_start, withdraw_req_end, game_version, App_Download_link, qr_code, gpay_number, phonepe_number, single_min_coin, single_max_coin, patti_min_coin, patti_max_coin, jodi_min_coin, jodi_max_coin, cp_min_coin, cp_max_coin, single_max_bids')
            ->where('admin_id', getAdminIdFromClientId(CLIENT_ID))
            ->get();

        $response = array();
        $result = $query->getRowArray();

        foreach ($result as $key => $value) {
            $response[$key] = $value != '' ? $value : NULL;
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get All Settings Data
     */
    public function trans()
    {
        $cust_code = $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        $query = $this->db->table('wallet_trans')
            ->select('*')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->where('txn_reference IS NOT NULL')
            ->get();

        $response = array();
        $result = $query->getResultArray();

        foreach ($result as $key => $value) {
            $response[$key] = $value != '' ? $value : NULL;
        }

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Get All Transactions of a Customer
     */
    public function transactions()
    {
        $cust_code = $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);
        $records_per_page = !empty($this->request->getGet('limit')) ? intval($this->request->getGet('limit')) : 10;

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $response = array(
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            );
            return $this->response->setJSON($response)->setStatusCode(404);
        }

        $query = $this->db->table('wallet_trans')
            ->select('id, trans_code, amount, type, purpose, created_on')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get();

        $result = $query->getResultArray();
        $response = array(
            'requested_records' => (string) $records_per_page,
            'records_in_response' => (string) count($result),
            'data' => array_reverse($result)
        );

        return $this->response->setJSON($response);
    }

    public function new_transactions()
    {
        $cust_code = $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 7 days'));
        if (is_null($cust_code)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'customer code is required'
            ]);
        }

        // Validate ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_FAILURE,
                'message' => 'Customer not found'
            ])->setStatusCode(404);
        }

        $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
        FROM wallet_trans AS w_t
        LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
        LEFT JOIN category AS c ON g.cat_id = c.id
        WHERE w_t.cust_code = ? AND w_t.admin_id = ? AND DATE(w_t.created_on) BETWEEN ? AND ?
        ORDER BY w_t.created_on ASC";

        $query = $this->db->query($sql, [$cust_code, $admin_id, $start, $end]);
        $customerWalletData = $query->getResultArray();
        $totalRecords = count($customerWalletData);

        $finalData = [];
        for ($i = 0; $i < $totalRecords; $i++) {
            $tempData = $customerWalletData[$i];
            $cat_id = $tempData['cat_id'];
            $amount = $tempData['amount'];

            $gameCode = $tempData['txn_reference'];
            $bidOnDate = $tempData['created_on'];
            if ($tempData['purpose'] == 'Bidding') {
                // find bidding data
                $sql = "SELECT type AS game_type, number, amount
                FROM bidding
                WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND bid_on = ?";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerBiddingData = $query->getResultArray();

                // Extract play time from bid_on timestamp
                $play_time = date('h:i A', strtotime($bidOnDate));

                $tempData['trans_desp'] = 'Played ' . $tempData['label'] . ' ';
                $tempData['trans_desp'] .= $tempData['game_name'] . ' ';

                $totalAmount = 0;
                foreach ($customerBiddingData as $biddingData) {
                    $totalAmount += $biddingData['amount'];
                    // Format: game_type - number (amount)
                    $tempData['trans_desp'] .= $biddingData['game_type'] . ' - ';
                    $tempData['trans_desp'] .= $biddingData['number'] . ' (' . $biddingData['amount'] . ')';
                    $tempData['trans_desp'] .= ', ';
                }
                // Remove trailing comma and space
                $tempData['trans_desp'] = rtrim($tempData['trans_desp'], ', ');
                // Add time once at the end
                $tempData['trans_desp'] .= ' at ' . $play_time;
                $tempData['point'] = $totalAmount;
            } elseif ($tempData['purpose'] == 'Winning Price') {

                $bidOnDate = (new \DateTime($bidOnDate))->format('Y-m-d');
                $sql = "SELECT type AS game_type, number, amount
                FROM bidding
                WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND DATE(bid_on) = ? AND status='W'";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerWinningBids = $query->getResultArray();


                $tempData['trans_desp'] = 'Winning Price for ' . $tempData['label'] . ' ' . $tempData['game_name'];
                $types = array_column($customerWinningBids, 'game_type');


                if (!is_null($cat_id) && !empty($types)) {
                    $sql = "SELECT * FROM wining_price WHERE cat_id = ? AND game_type IN ?";
                    $query = $this->db->query($sql, [$cat_id, $types]);
                    $winingPriceConfigs = $query->getResultArray();

                    $tempBids = [];
                    foreach ($winingPriceConfigs as $priceConfig) {

                        $key = array_search($priceConfig['game_type'], array_column($customerWinningBids, 'game_type'));
                        $getBidAmount = $customerWinningBids[$key]['amount'];

                        if ($priceConfig['type'] == 'Percentage') {
                            // caluclate amount
                            $totalAmount = floatval($getBidAmount) + (floatval($getBidAmount) * floatval($priceConfig['value']) * 0.01);
                            if ($totalAmount == $amount) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        } else if ($priceConfig['type'] == 'Multiply') {
                            $totalAmount = floatval($getBidAmount) * floatval($priceConfig['value']);
                            if ($totalAmount == $amount) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        }
                    }

                    if (!empty($tempBids)) {
                        foreach ($tempBids as $customerWinningBid) {
                            $tempData['trans_desp'] .= ' ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                        }
                    }
                } else {
                    foreach ($customerWinningBids as $customerWinningBid) {
                        $tempData['trans_desp'] .= ' ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                    }
                }

                $tempData['point'] = $customerWalletData[$i]['amount'];
                $transaction_time = date('h:i A', strtotime($tempData['created_on']));
                $tempData['trans_desp'] .= ' at ' . $transaction_time;
            } else {
                $tempData['point'] = $customerWalletData[$i]['amount'];
                $transaction_time = date('h:i A', strtotime($tempData['created_on']));
                $tempData['trans_desp'] = $tempData['purpose'] . ' at ' . $transaction_time;
            }

            $customerWalletBalance = 0;
            if ($customerWalletData[$i]['amount'] > 0) {
                $customerWalletBalance = $customerWalletData[$i]['amount'];
            } else {
                $customerWalletBalance = -($customerWalletData[$i]['amount']);
            }
            if ($i == 0) {
                $tempData['previous_amount'] = $customerWalletData[0]['amount'];
                $tempData['current_amount'] = ($customerWalletData[$i]['type'] == 'CR') ? $tempData['previous_amount'] + $customerWalletBalance : $tempData['previous_amount'] - $customerWalletBalance;
            } else {
                $tempData['previous_amount'] = $finalData[$i - 1]['current_amount'];
                $tempData['current_amount'] = ($customerWalletData[$i]['type'] == 'CR') ? $tempData['previous_amount'] + $customerWalletBalance : $tempData['previous_amount'] - $customerWalletBalance;
            }

            $tempData['current_amount'] = floatval($tempData['current_amount']);

            $finalData[] = $tempData;
        }

        foreach ($finalData as &$data) {
            $data['current_amount'] = number_format($data['current_amount'], 2);
            $data['point'] = number_format($data['point'], 2);
        }

        return $this->response->setJSON(array_reverse($finalData));
    }


    public function modified_transactions()
    {
        $cust_code = $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime($end . ' - 2 days'));
        if (is_null($cust_code)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'customer code is required'
            ]);
        }

        // Validate customer ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Customer not found'
            ])->setStatusCode(404);
        }

        $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
        FROM wallet_trans AS w_t
        LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
        LEFT JOIN category AS c ON g.cat_id = c.id
        WHERE w_t.cust_code = ? AND w_t.admin_id = ? AND DATE(w_t.created_on) BETWEEN ? AND ?
        ORDER BY w_t.created_on ASC";

        $query = $this->db->query($sql, [$cust_code, $admin_id, $start, $end]);
        $customerWalletData = $query->getResultArray();
        $totalRecords = count($customerWalletData);

        $finalData = [];
        for ($i = 0; $i < $totalRecords; $i++) {
            $tempData = $customerWalletData[$i];
            $cat_id = $tempData['cat_id'];
            $amount = $tempData['amount'];

            $gameCode = $tempData['txn_reference'];
            $bidOnDate = $tempData['created_on'];
            if ($tempData['purpose'] == 'Bidding') {
                // find bidding data
                $sql = "SELECT type AS game_type, number, amount
                FROM bidding
                WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND bid_on = ?";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerBiddingData = $query->getResultArray();

                // Extract play time from bid_on timestamp
                $play_time = date('h:i A', strtotime($bidOnDate));

                $tempData['trans_desp'] = 'Played ' . $tempData['label'] . ' ';
                $tempData['trans_desp'] .= $tempData['game_name'] . ' ';

                $totalAmount = 0;
                foreach ($customerBiddingData as $biddingData) {
                    $totalAmount += $biddingData['amount'];
                    // Format: game_type - number (amount)
                    $tempData['trans_desp'] .= $biddingData['game_type'] . ' - ';
                    $tempData['trans_desp'] .= $biddingData['number'] . ' (' . $biddingData['amount'] . ')';
                    $tempData['trans_desp'] .= ', ';
                }
                // Remove trailing comma and space
                $tempData['trans_desp'] = rtrim($tempData['trans_desp'], ', ');
                // Add time once at the end
                $tempData['trans_desp'] .= ' at ' . $play_time;
                $tempData['point'] = $totalAmount;
            } elseif ($tempData['purpose'] == 'Winning Price') {

                $bidOnDate = (new \DateTime($bidOnDate))->format('Y-m-d');
                $sql = "SELECT type AS game_type, number, amount
                FROM bidding
                WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND DATE(bid_on) = ? AND status='W'";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerWinningBids = $query->getResultArray();


                $tempData['trans_desp'] = 'Winning Price for ' . $tempData['label'] . ' ' . $tempData['game_name'];
                $types = array_column($customerWinningBids, 'game_type');


                if (!is_null($cat_id) && !empty($types)) {
                    $sql = "SELECT * FROM wining_price WHERE cat_id = ? AND game_type IN ?";
                    $query = $this->db->query($sql, [$cat_id, $types]);
                    $winingPriceConfigs = $query->getResultArray();

                    $tempBids = [];
                    foreach ($winingPriceConfigs as $priceConfig) {

                        $key = array_search($priceConfig['game_type'], array_column($customerWinningBids, 'game_type'));
                        $getBidAmount = $customerWinningBids[$key]['amount'];

                        if ($priceConfig['type'] == 'Percentage') {
                            // caluclate amount
                            $totalAmount = floatval($getBidAmount) + (floatval($getBidAmount) * floatval($priceConfig['value']) * 0.01);
                            if ($totalAmount == $amount) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        } else if ($priceConfig['type'] == 'Multiply') {
                            $totalAmount = floatval($getBidAmount) * floatval($priceConfig['value']);
                            if ($totalAmount == $amount) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        }
                    }

                    if (!empty($tempBids)) {
                        foreach ($tempBids as $customerWinningBid) {
                            $tempData['trans_desp'] .= ' ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                        }
                    }
                } else {
                    foreach ($customerWinningBids as $customerWinningBid) {
                        $tempData['trans_desp'] .= ' ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                    }
                }

                $tempData['point'] = $customerWalletData[$i]['amount'];
                $transaction_time = date('h:i A', strtotime($tempData['created_on']));
                $tempData['trans_desp'] .= ' at ' . $transaction_time;
            } else {
                $tempData['point'] = $customerWalletData[$i]['amount'];
                $transaction_time = date('h:i A', strtotime($tempData['created_on']));
                $tempData['trans_desp'] = $tempData['purpose'] . ' at ' . $transaction_time;
            }

            $customerWalletBalance = 0;
            if ($customerWalletData[$i]['amount'] > 0) {
                $customerWalletBalance = $customerWalletData[$i]['amount'];
            } else {
                $customerWalletBalance = -($customerWalletData[$i]['amount']);
            }
            if ($i == 0) {
                $tempData['previous_amount'] = $customerWalletData[0]['amount'];
                $tempData['current_amount'] = ($customerWalletData[$i]['type'] == 'CR') ? $tempData['previous_amount'] + $customerWalletBalance : $tempData['previous_amount'] - $customerWalletBalance;
            } else {
                $tempData['previous_amount'] = $finalData[$i - 1]['current_amount'];
                $tempData['current_amount'] = ($customerWalletData[$i]['type'] == 'CR') ? $tempData['previous_amount'] + $customerWalletBalance : $tempData['previous_amount'] - $customerWalletBalance;
            }

            $tempData['current_amount'] = floatval($tempData['current_amount']);

            $finalData[] = $tempData;
        }

        foreach ($finalData as &$data) {
            $data['current_amount'] = number_format($data['current_amount'], 2);
            $data['point'] = number_format($data['point'], 2);
        }

        return $this->response->setJSON(array_reverse($finalData));
    }

    /**
     * Get all transactions for a customer with pagination and optional date range filter
     * Returns complete transaction history from wallet creation to latest transaction
     *
     * @GET /api/all_transactions?cust_code=CUST006392&page=1&limit=20&start_date=2024-01-01&end_date=2024-12-31
     */
    public function all_transactions()
    {
        $cust_code = $this->request->getGet('cust_code');
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        $page = $this->request->getGet('page') ?? 1;
        $limit = $this->request->getGet('limit') ?? 20;
        $start_date = $this->request->getGet('start_date');
        $end_date = $this->request->getGet('end_date');

        // Validate cust_code
        if (is_null($cust_code)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'customer code is required'
            ]);
        }

        // Validate customer ownership
        $customer = $this->db->table('customers')
            ->select('id')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Customer not found'
            ])->setStatusCode(404);
        }

        // Validate pagination parameters
        $page = max(1, (int) $page);
        $limit = max(1, min(100, (int) $limit)); // Max 100 per page
        $offset = ($page - 1) * $limit;

        // Build date filter condition
        $dateCondition = '';
        $params = [$cust_code, $admin_id, (int) $limit, (int) $offset];

        if ($start_date && $end_date) {
            $dateCondition = 'AND DATE(w_t.created_on) BETWEEN ? AND ?';
            $params = [$cust_code, $admin_id, $start_date, $end_date, (int) $limit, (int) $offset];
        } elseif ($start_date) {
            $dateCondition = 'AND DATE(w_t.created_on) >= ?';
            $params = [$cust_code, $admin_id, $start_date, (int) $limit, (int) $offset];
        } elseif ($end_date) {
            $dateCondition = 'AND DATE(w_t.created_on) <= ?';
            $params = [$cust_code, $admin_id, $end_date, (int) $limit, (int) $offset];
        }

        // Main query with LEFT JOINs for game and category details
        $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
                FROM wallet_trans AS w_t
                LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
                LEFT JOIN category AS c ON g.cat_id = c.id
                WHERE w_t.cust_code = ? AND w_t.admin_id = ? $dateCondition
                ORDER BY w_t.id DESC
                LIMIT ? OFFSET ?";

        $query = $this->db->query($sql, $params);
        $transactions = $query->getResultArray();

        // Recalculate balances to ensure consistency across transaction chain
        $transactions = $this->recalcTransactionBalances($transactions, $cust_code, $admin_id);

        // Build count query with same date filter
        $countParams = [$cust_code];
        $countDateCondition = '';

        if ($start_date && $end_date) {
            $countDateCondition = 'AND DATE(created_on) BETWEEN ? AND ?';
            $countParams = [$cust_code, $start_date, $end_date];
        } elseif ($start_date) {
            $countDateCondition = 'AND DATE(created_on) >= ?';
            $countParams = [$cust_code, $start_date];
        } elseif ($end_date) {
            $countDateCondition = 'AND DATE(created_on) <= ?';
            $countParams = [$cust_code, $end_date];
        }

        $total = $this->db->table('wallet_trans')
            ->where('cust_code', $cust_code)
            ->where('admin_id', $admin_id);

        if ($countDateCondition) {
            if ($start_date && $end_date) {
                $total = $total->where("DATE(created_on) >=", $start_date)
                    ->where("DATE(created_on) <=", $end_date);
            } elseif ($start_date) {
                $total = $total->where("DATE(created_on) >=", $start_date);
            } elseif ($end_date) {
                $total = $total->where("DATE(created_on) <=", $end_date);
            }
        }

        $total = $total->countAllResults(false);

        // Enrich transactions with bidding/winning details
        foreach ($transactions as &$tx) {
            $tx['point'] = $tx['amount'];
            $gameCode = $tx['txn_reference'];
            $bidOnDate = $tx['created_on'];
            $cat_id = $tx['cat_id'];

            if ($tx['purpose'] == 'Bidding') {
                // Fetch bidding details
                $sql = "SELECT type AS game_type, number, amount
                        FROM bidding
                        WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND bid_on = ?";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerBiddingData = $query->getResultArray();

                // Extract play time from bid_on timestamp
                $play_time = date('h:i A', strtotime($bidOnDate));

                $tx['trans_desp'] = 'Played ' . $tx['label'] . ' ';
                $tx['trans_desp'] .= $tx['game_name'] . ' ';

                $totalAmount = 0;
                foreach ($customerBiddingData as $biddingData) {
                    $totalAmount += $biddingData['amount'];
                    // Format: game_type - number (amount)
                    $tx['trans_desp'] .= $biddingData['game_type'] . ' - ';
                    $tx['trans_desp'] .= $biddingData['number'] . ' (' . $biddingData['amount'] . ')';
                    $tx['trans_desp'] .= ', ';
                }
                // Remove trailing comma and space
                $tx['trans_desp'] = rtrim($tx['trans_desp'], ', ');
                // Add time once at the end
                $tx['trans_desp'] .= ' at ' . $play_time;
                $tx['point'] = $totalAmount;
            } elseif ($tx['purpose'] == 'Winning Price') {
                $bidOnDate = (new \DateTime($bidOnDate))->format('Y-m-d');
                $sql = "SELECT type AS game_type, number, amount
                        FROM bidding
                        WHERE cust_code = ? AND admin_id = ? AND game_code = ? AND DATE(bid_on) = ? AND status='W'";

                $query = $this->db->query($sql, [$cust_code, $admin_id, $gameCode, $bidOnDate]);
                $customerWinningBids = $query->getResultArray();

                $tx['trans_desp'] = 'Winning Price for ' . $tx['label'] . ' ' . $tx['game_name'];
                $types = array_column($customerWinningBids, 'game_type');

                if (!is_null($cat_id) && !empty($types)) {
                    $sql = "SELECT * FROM wining_price WHERE cat_id = ? AND game_type IN ?";
                    $query = $this->db->query($sql, [$cat_id, $types]);
                    $winingPriceConfigs = $query->getResultArray();

                    $tempBids = [];
                    foreach ($winingPriceConfigs as $priceConfig) {
                        $key = array_search($priceConfig['game_type'], array_column($customerWinningBids, 'game_type'));
                        if ($key === false)
                            continue;
                        $getBidAmount = $customerWinningBids[$key]['amount'];

                        if ($priceConfig['type'] == 'Percentage') {
                            $totalAmount = floatval($getBidAmount) + (floatval($getBidAmount) * floatval($priceConfig['value']) * 0.01);
                            if ($totalAmount == $tx['amount']) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        } else if ($priceConfig['type'] == 'Multiply') {
                            $totalAmount = floatval($getBidAmount) * floatval($priceConfig['value']);
                            if ($totalAmount == $tx['amount']) {
                                $tempBids[] = $customerWinningBids[$key];
                            }
                        }
                    }

                    if (!empty($tempBids)) {
                        foreach ($tempBids as $customerWinningBid) {
                            $tx['trans_desp'] .= ' ' . $customerWinningBid['game_type'] . ' - ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                        }
                    }
                } else {
                    foreach ($customerWinningBids as $customerWinningBid) {
                        $tx['trans_desp'] .= ' ' . $customerWinningBid['game_type'] . ' - ' . $customerWinningBid['number'] . '(' . number_format($customerWinningBid['amount'], 2) . ')';
                    }
                }
                $tx['point'] = $tx['amount'];
                $transaction_time = date('h:i A', strtotime($tx['created_on']));
                $tx['trans_desp'] .= ' at ' . $transaction_time;
            } else {
                $transaction_time = date('h:i A', strtotime($tx['created_on']));
                $tx['trans_desp'] = $tx['purpose'] . ' at ' . $transaction_time;
            }

            // Format amounts
            $tx['current_amount'] = number_format($tx['current_amount'], 2);
            $tx['point'] = number_format($tx['point'], 2);
        }

        // Calculate pagination metadata
        $total_pages = ceil($total / $limit);

        return $this->response->setJSON([
            'status' => 'success',
            'data' => $transactions,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $total,
                'total_pages' => $total_pages,
                'has_next_page' => $page < $total_pages,
                'has_prev_page' => $page > 1
            ]
        ]);
    }

    /**
     * Recalculate prev_amount and current_amount for transactions
     * to ensure balance consistency across the transaction chain.
     *
     * @param array $transactions Transactions (DESC order by id)
     * @param string $cust_code Customer code
     * @param int $admin_id Admin ID for multi-tenant isolation
     * @return array Transactions with recalculated balances
     */
    private function recalcTransactionBalances(array $transactions, string $cust_code, int $admin_id): array
    {
        if (empty($transactions)) {
            return $transactions;
        }

        // Reverse to process in chronological order (oldest first)
        $chronological = array_reverse($transactions);

        // Get balance before the first (oldest) transaction in this batch
        $firstTxnId = $chronological[0]['id'];
        $runningBalance = $this->getBalanceBeforeTransaction($cust_code, $admin_id, $firstTxnId);

        foreach ($chronological as &$tx) {
            $tx['prev_amount'] = number_format($runningBalance, 2, '.', '');

            if ($tx['type'] == 'CR') {
                $runningBalance += floatval($tx['amount']);
            } else {
                $runningBalance -= floatval($tx['amount']);
            }

            $tx['current_amount'] = number_format($runningBalance, 2, '.', '');
        }

        // Return in DESC order (newest first) as expected by frontend
        return array_reverse($chronological);
    }

    /**
     * Get the wallet balance before a specific transaction by summing
     * all prior transactions in chronological order.
     *
     * @param string $cust_code Customer code
     * @param int $admin_id Admin ID for multi-tenant isolation
     * @param int $txnId Transaction ID (exclusive)
     * @return float Balance before this transaction
     */
    private function getBalanceBeforeTransaction(string $cust_code, int $admin_id, int $txnId): float
    {
        $sql = "SELECT
                    SUM(CASE WHEN type = 'CR' THEN amount ELSE -amount END) as balance
                FROM wallet_trans
                WHERE cust_code = ? AND admin_id = ? AND id < ?
                ORDER BY id ASC";

        $result = $this->db->query($sql, [$cust_code, $admin_id, $txnId])->getRowArray();
        return floatval($result['balance'] ?? 0);
    }


    /**
     * @Desc:Push Test
     */
    public function test_push()
    {
        $token = $this->request->getVar('token');

        $req_data = array(
            'to' => $token,
            'title' => 'Test',
            'body' => 'test push notification'
        );

        $headers = array('Content-Type: application/json');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://exp.host/--/api/v2/push/send");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($req_data));  //Post Fields
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($ch);

        return $this->response->setJSON($response);
    }

    /**
     * @Desc: Send OTP via MessageCentral API with wallet integration and rate limiting
     *
     * POST /api/sendOtp
     * Parameters:
     *   - mobile: Mobile number (10 digits or 12 with country code)
     *   - flowType: 'SMS' or 'WHATSAPP' (default: 'SMS')
     *   - purpose: 'SignUp' or 'ResetPassword' (default: 'SignUp')
     *
     * Features:
     *   - Multi-layered rate limiting (per-mobile, per-IP)
     *   - Wallet deduction with transaction safety
     *   - MessageCentral API integration
     *   - Comprehensive OTP logging for compliance
     *   - Multi-tenant isolation via admin_id
     */
    public function sendOtp()
    {
        // Get POST parameters
        $mobile = $this->request->getPost('mobile');
        $flowType = $this->request->getPost('flowType') ?? 'SMS';
        $purpose = $this->request->getPost('purpose') ?? 'SignUp';

        // Validate mobile number
        if (empty($mobile)) {
            return $this->fail_response('Mobile number is required');
        }

        // Validate mobile format (10 digits or 12 with country code)
        if (!preg_match('/^[0-9]{10,12}$/', $mobile)) {
            return $this->fail_response('Invalid mobile number format');
        }

        // Extract 10-digit mobile number (remove country code if present)
        // MessageCentral API expects mobileNumber WITHOUT country code
        // Input examples: "7001849004" (10 digits) or "917001849004" (12 digits)
        // We need to send "7001849004" to the API
        if (strlen($mobile) === 12 && strpos($mobile, '91') === 0) {
            // Remove the '91' prefix to get 10-digit number
            $mobile = substr($mobile, 2);
        }

        // NOTE: MessageCentral API expects:
        // - countryCode: "91" (separate parameter)
        // - mobileNumber: "7001849004" (10 digits WITHOUT country code)

        // Normalize flowType: convert to uppercase for API consistency
        // Accepts 'whatsapp', 'WhatsApp', 'WHATSAPP' and normalizes to 'WHATSAPP'
        $flowType = strtoupper($flowType);

        // Validate flowType
        if (!in_array($flowType, ['SMS', 'WHATSAPP'])) {
            return $this->fail_response('Invalid flow type');
        }

        // Get admin_id from CLIENT_ID
        $admin_id = getAdminIdFromClientId(CLIENT_ID);

        // Get admin's SMS settings (cost and MessageCentral credentials)
         $query = $this->db->table('tbl_sms_settings')
            ->select('sms_cost, whatsapp_cost, messagecentral_customer_id, sms_qty, messagecentral_key')
            ->where('admin_id', $admin_id)
            ->where('is_active', 1)
            ->get();

        $settings = $query->getRowArray();

        if (!$settings) {
            return $this->fail_response('SMS settings not configured for your account');
        }

        // Extract both SMS and WhatsApp costs for variable billing
        $smsCost = (float) ($settings['sms_cost'] ?? 0.00);
        $whatsappCost = (float) ($settings['whatsapp_cost'] ?? 0.00);

        // Validate WhatsApp cost before attempting WhatsApp delivery
        // This prevents API call failures due to missing billing configuration
        if ($flowType === 'WHATSAPP' && $whatsappCost <= 0) {
            return $this->fail_response('WhatsApp cost not configured. Please use SMS or contact admin.');
        }

        // For SMS-only, validate SMS cost
        if ($flowType === 'SMS' && $smsCost <= 0) {
            return $this->fail_response('SMS cost not configured');
        }

        // Load required models and services
        $rateLimitModel = new \App\Models\OtpRateLimitModel();
        $otpLogModel = new \App\Models\OtpLogModel();
        $messageCentral = new \App\Libraries\MessageCentralService(
                            $settings['messagecentral_customer_id'],
                            $settings['messagecentral_key']
                        );

        // IP address for rate limiting
        $ip = $this->request->getIPAddress();

        // =====================================================================
        // START TRANSACTION - Ensure atomic SMS credit deduction and OTP logging
        // =====================================================================
        $this->db->transStart();

        try {
            // =================================================================
            // Step 1: Check rate limits (multi-layered defense)
            // =================================================================

            // Layer 1: Per-mobile number limit (PRIMARY DEFENSE)
            $allowed = $rateLimitModel->checkLimit('mobile', $mobile, 20, 3600, $admin_id);
            if (!$allowed) {
                $this->db->transRollback();
                return $this->fail_response('Too many OTP requests for this mobile number. Please try again later.');
            }

            // Layer 2: Per-IP burst protection (SECONDARY LAYER)
            $ipAllowed = $rateLimitModel->checkLimit('ip_address', $ip, 10, 3600, $admin_id);
            if (!$ipAllowed) {
                $this->db->transRollback();
                return $this->fail_response('Too many requests from your location. Please try again later.');
            }

            // =================================================================
            // Step 2: Check admin SMS balance BEFORE sending OTP
            // =================================================================

            // IMPORTANT: Admins have SMS credits in tbl_sms_settings.sms_qty
            // We deduct from sms_qty, NOT from customer wallet!
            // Customer wallet is for betting deposits/withdrawals only

            // Overdraft buffer: Allow negative balance up to -10 SMS
            // Only reject if balance is below -10
            $currentSmsQty = (int) $settings['sms_qty'];
            $overdraftBuffer = 10; // Allow 10 SMS overdraft

            if ($currentSmsQty < -$overdraftBuffer) {
                $this->db->transRollback();
                return $this->fail_response("Admin SMS balance exhausted. Overdraft buffer exceeded. Please recharge SMS credits. Current balance: {$currentSmsQty}");
            }

            // =================================================================
            // Step 3: Check if there's already a recent valid OTP (prevent duplicate API calls)
            // =================================================================
            // MessageCentral charges even for REQUEST_ALREADY_EXISTS errors
            // So we check our own database first to avoid unnecessary charges

            $recentOtp = $otpLogModel->getLatestOtp($mobile, $admin_id, $purpose);

            // OTP timeout from MessageCentral is 60 seconds
            $otpTimeoutSeconds = 60;
            $recentOtpSentTime = strtotime($recentOtp['sent_at'] ?? '2000-01-01');
            $timeSinceLastOtp = time() - $recentOtpSentTime;

            if ($recentOtp && $timeSinceLastOtp < $otpTimeoutSeconds) {
                $remainingTime = $otpTimeoutSeconds - $timeSinceLastOtp;
                log_message('info', "Recent OTP exists for {$mobile}, sent {$timeSinceLastOtp}s ago. Returning existing OTP to avoid MessageCentral charge.");

                $this->db->transRollback(); // Rollback since we're not making changes
                return $this->response->setJSON([
                    'check' => $this->CHECK_TYPE_SUCCESS,
                    'message' => "OTP already sent recently. Please wait {$remainingTime} seconds before requesting again.",
                    'data' => [
                        'verificationId' => $recentOtp['verification_id'],
                        'mobileNumber' => $mobile,
                        'resend_in' => $remainingTime,
                        'is_cached' => true
                    ]
                ]);
            }

            // =================================================================
            // Step 4: Call MessageCentral API to send OTP with WhatsApp fallback
            // =================================================================

            // Track what flow type was attempted vs what actually succeeded
            $attemptedFlowType = $flowType;
            $actualFlowType = $flowType;

            // Check if WhatsApp is enabled (disabled by default until properly configured)
            $whatsappEnabled = filter_var(env('messagecentral.enable_whatsapp', 'false'), FILTER_VALIDATE_BOOLEAN);

            // If WhatsApp requested but not enabled, force SMS
            if ($flowType === 'WHATSAPP' && !$whatsappEnabled) {
                log_message('info', "WhatsApp flow requested but not enabled. Using SMS instead.");
                $flowType = 'SMS';
                $actualFlowType = 'SMS';
            }

            // Calculate max cost for balance check (use higher of the two for WhatsApp requests)
            $maxCost = ($flowType === 'WHATSAPP') ? max($smsCost, $whatsappCost) : $smsCost;

            if ($flowType === 'WHATSAPP') {
                // Try WhatsApp first
                $otp_response = $messageCentral->sendOtp($mobile, 'WHATSAPP', 6); // 6-digit OTP

                // Check if WhatsApp succeeded
                // MessageCentral returns: {"requestId": "...", "type": "SMS", "message": "SUCCESS", ...}
                // Success if: HTTP 200/201 AND has requestId AND message is not an error
                $whatsappSuccess = (
                    (isset($otp_response['data']['verificationId']) || isset($otp_response['requestId'])) &&
                    (isset($otp_response['message']) || isset($otp_response['status']))
                );

                // Check for explicit error in response
                $whatsappSuccess = $whatsappSuccess && !isset($otp_response['error']);

                if (!$whatsappSuccess) {
                    // WhatsApp failed - log and fallback to SMS
                    log_message('warning', "WhatsApp OTP failed for {$mobile}, falling back to SMS. Response: " . json_encode($otp_response));

                    // Try SMS fallback
                    $otp_response = $messageCentral->sendOtp($mobile, 'SMS', 6);
                    $actualFlowType = 'SMS';

                    // Check if SMS succeeded
                    $smsSuccess = (
                        (isset($otp_response['data']['verificationId']) || isset($otp_response['requestId'])) &&
                        !isset($otp_response['error'])
                    );

                    if (!$smsSuccess) {
                        throw new \Exception('Both WhatsApp and SMS delivery failed. Response: ' . json_encode($otp_response));
                    }
                }
                // If WhatsApp succeeded, $actualFlowType remains 'WHATSAPP'
            } else {
                // SMS-only path (no fallback)
                $otp_response = $messageCentral->sendOtp($mobile, 'SMS', 6);
                $actualFlowType = 'SMS';

                // Check if SMS succeeded
                $smsSuccess = (
                    (isset($otp_response['data']['verificationId']) || isset($otp_response['requestId'])) &&
                    !isset($otp_response['error'])
                );

                if (!$smsSuccess) {
                    throw new \Exception('OTP send failed. Response: ' . json_encode($otp_response));
                }
            }

            $verificationId = $otp_response['data']['verificationId'] ?? $otp_response['requestId'] ?? $otp_response['verificationId'] ?? null;

            if (empty($verificationId)) {
                throw new \Exception('No verificationId in response: ' . json_encode($otp_response));
            }

            // =================================================================
            // Step 5: Deduct from admin's SMS credits (only after successful API response)
            // =================================================================

            // Deduct from admin's sms_qty
            // We deduct 1 SMS credit per OTP sent
            $newSmsQty = $currentSmsQty - 1;
            $updateResult = $this->db->table('tbl_sms_settings')
                ->where('admin_id', $admin_id)
                ->update(['sms_qty' => $newSmsQty]);

            $affectedRows = $this->db->affectedRows();
            log_message('info', "SMS credit deducted for admin_id {$admin_id}. Previous qty: {$currentSmsQty}, New qty: {$newSmsQty}, FlowType: {$actualFlowType}, Affected rows: {$affectedRows}");

            // =================================================================
            // Step 5: Log OTP send operation with attempted vs actual tracking
            // =================================================================

            $otpLogData = [
                'admin_id' => $admin_id,
                'mobile_number' => $mobile,
                'country_code' => '91',
                'otp_code' => 'LOGGED_VIA_MESSAGECENTRAL', // Placeholder, actual OTP managed by MessageCentral
                'verification_id' => $verificationId,
                'provider_name' => 'messagecentral',
                'flow_type' => $actualFlowType, // Actual delivery method (for backward compatibility)
                'attempted_flow_type' => $attemptedFlowType, // What frontend requested
                'actual_flow_type' => $actualFlowType, // What actually succeeded
                'delivery_status' => ($attemptedFlowType === $actualFlowType) ? 'direct' : 'fallback',
                'purpose' => $purpose,
                'status' => 'sent',
                'ip_address' => $ip,
                'user_agent' => $this->request->getUserAgent()->getAgentString() ?? ''
            ];

            $otpLogId = $otpLogModel->logOtpSend($otpLogData);

            // =================================================================
            // Step 5: Record rate limit attempts
            // =================================================================

            $rateLimitModel->recordAttempt('mobile', $mobile, $admin_id);
            $rateLimitModel->recordAttempt('ip_address', $ip, $admin_id);

            // =================================================================
            // COMPLETE TRANSACTION
            // =================================================================

            $this->db->transComplete();

            if ($this->db->transStatus() === FALSE) {
                throw new \Exception('Transaction failed');
            }

            // Success response
            return $this->response->setJSON([
                'check' => $this->CHECK_TYPE_SUCCESS,
                'message' => 'OTP sent successfully',
                'data' => [
                    'verificationId' => $verificationId
                ]
            ]);

        } catch (\Exception $e) {
            // Rollback transaction on any error
            $this->db->transRollback();

            // Log error for debugging
            log_message('error', "sendOtp error: " . $e->getMessage());

            return $this->fail_response('Failed to send OTP. Please try again.');
        }
    }

    public function fetch_notifications($cust_code)
    {
        // Get admin_id for this customer
        $customer = $this->db->table('customers')
            ->select('admin_id')
            ->where('cust_code', $cust_code)
            ->get()
            ->getRow();

        if (!$customer) {
            return $this->response->setJSON([]);
        }

        // Fetch notifications filtered by admin_id
        $query = $this->db->table('tbl_notification')
            ->select('id, title, body')
            ->where('admin_id', $customer->admin_id)
            ->limit(30)
            ->orderBy("id", "desc")
            ->get();

        $result = $query->getResultArray();

        return $this->response->setJSON($result);
    }

}
