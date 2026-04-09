# Architecture Patterns: OTP System Integration with CodeIgniter 4

**Domain:** SMS OTP System for Multi-Tenant Gaming Platform
**Researched:** 2025-01-20
**Overall confidence:** HIGH

## Executive Summary

The OTP system should integrate with the existing CodeIgniter 4 multitenant architecture following established patterns in the codebase. Based on analysis of the current system, the recommended architecture uses a **Service Layer Pattern** with clear separation of concerns: Controllers handle requests, Services contain business logic, Models manage data persistence, and Libraries handle external API integrations.

This approach maintains consistency with existing patterns (like the notification system) while providing the isolation needed for OTP-specific functionality including rate limiting, logging, and wallet integration.

## Recommended Architecture

### Overall Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                         Mobile App / Client                      │
└─────────────────────────────┬───────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                          Api.php (Controller)                    │
│  - verify_mobile()     - Validates mobile, triggers OTP send    │
│  - verify_otp()        - Verifies OTP code                       │
│  - resend_otp()        - Handles resend with rate limiting      │
└─────────────┬───────────────────────────────────┬───────────────┘
              │                                   │
              │ Validation                        │ Authorization
              ▼                                   ▼
┌─────────────────────────────┐     ┌──────────────────────────────┐
│  Customer Model             │     │  RateLimiter Service         │
│  - check mobile exists      │     │  - check limits              │
│  - validate ownership       │     │  - track attempts            │
└──────────────┬──────────────┘     └──────────────┬───────────────┘
               │                                   │
               └───────────────┬───────────────────┘
                               │
                               ▼
              ┌──────────────────────────────────────────┐
              │        OTPService (Library)               │
              │  - generate OTP code                     │
              │  - orchestrate sending flow              │
              │  - coordinate wallet deduction           │
              │  - manage logging                        │
              └─────────────┬──────────────┬─────────────┘
                            │              │
                            │              ▼
                            │    ┌─────────────────────┐
                            │    │ MessageCentral API  │
                            │    │ (HTTP Client)       │
                            │    └─────────────────────┘
                            ▼
              ┌──────────────────────────────────────────┐
              │         Data Layer (Models)              │
              │  ┌──────────────┐  ┌─────────────────┐  │
              │  │ OtpLog Model │  │ Wallet Model    │  │
              │  │ - log OTP   │  │ - deduct SMS   │  │
              │  │ - verify    │  │   cost          │  │
              │  └──────────────┘  └─────────────────┘  │
              └──────────────────────────────────────────┘
                               │
                               ▼
              ┌──────────────────────────────────────────┐
              │            Database (MySQL)              │
              │  - otp_logs (new table)                  │
              │  - wallet (existing)                     │
              │  - wallet_trans (existing)               │
              │  - tbl_sms_settings (extended)           │
              └──────────────────────────────────────────┘
```

### Component Boundaries

| Component | Responsibility | Communicates With |
|-----------|---------------|-------------------|
| **Api.php (Controller)** | Handle HTTP requests, validate input, return JSON responses | OTPService, Models |
| **OTPService (Library)** | Business logic: OTP generation, send orchestration, wallet coordination | MessageCentralClient, Models, RateLimiter |
| **MessageCentralClient (Library)** | External API communication, HTTP requests, response handling | MessageCentral API only |
| **OtpLog (Model)** | Data persistence for OTP records, verification lookups | Database only |
| **RateLimiter (Service)** | Rate limit enforcement, attempt tracking | Cache/Database |
| **Wallet (Model)** | SMS cost deduction, transaction logging | Database only |

### Data Flow

#### Flow 1: OTP Send (verify_mobile endpoint)

```
1. Mobile App Request
   POST /api/verify_mobile
   { mobile: "9876543210", purpose: "SignUp" }

2. Controller (Api.php)
   ├─ Validate input (mobile format, purpose)
   ├─ Call RateLimiter::checkSendLimit(mobile)
   │  └─ Returns: true/false + retry_after
   ├─ Call Customer::checkExists(mobile, admin_id)
   │  └─ For SignUp: must NOT exist
   │  └─ For ResetPassword: must exist
   ├─ Call OTPService::sendOTP(mobile, purpose, admin_id)

3. OTPService (Library)
   ├─ Generate OTP code (4-digit random)
   ├─ Get SMS settings from tbl_sms_settings
   ├─ Call Wallet::getBalance(admin_id)
   │  └─ Check if sufficient SMS balance exists
   ├─ START TRANSACTION
   │  ├─ Call Wallet::deduct_balance(admin_id, sms_cost)
   │  ├─ Call Wallet::add_transaction([purpose: 'SMS OTP'])
   │  ├─ Call OtpLog::create([mobile, otp, expires_at])
   │  ├─ Call MessageCentralClient::sendSMS(mobile, message)
   │  └─ COMMIT on success, ROLLBACK on failure
   └─ Return success/failure result

4. MessageCentralClient (Library)
   ├─ Build API request with credentials
   ├─ Execute HTTP POST to MessageCentral API
   ├─ Parse response (success/failure, message_id)
   └─ Return standardized result

5. Controller Response
   { check: "success", data: { mobile: "...", mcode: "..." } }
```

#### Flow 2: OTP Verification (verify_otp endpoint)

```
1. Mobile App Request
   POST /api/verify_otp
   { mobile: "9876543210", otp: "1234", purpose: "SignUp" }

2. Controller (Api.php)
   ├─ Validate input
   ├─ Call RateLimiter::checkVerifyLimit(mobile)
   ├─ Call OtpLog::verify(mobile, otp, purpose, admin_id)
   │  └─ Checks: code match, not expired, not already used

3. OtpLog Model
   ├─ Query otp_logs table
   │  WHERE mobile = ? AND otp = ? AND purpose = ?
   │    AND admin_id = ? AND used_at IS NULL
   │    AND expires_at > NOW()
   ├─ If found: UPDATE used_at = NOW()
   └─ Return: true/false

4. Controller Response
   { check: "success", message: "OTP verified" }
```

#### Flow 3: OTP Resend (resend_otp endpoint)

```
1. Mobile App Request
   POST /api/resend_otp
   { mobile: "9876543210", purpose: "SignUp" }

2. Controller (Api.php)
   ├─ Call RateLimiter::checkResendLimit(mobile)
   │  └─ Allow max 3 resends per hour
   ├─ Follow same flow as OTP Send (Flow 1)
   └─ May reuse existing OTP (if not expired) or generate new

3. Response
   { check: "success", message: "OTP resent" }
```

## Patterns to Follow

### Pattern 1: Service Layer in Libraries

**What:** Business logic encapsulated in Library classes, not Controllers
**When:** Complex multi-step operations involving external APIs and transactions
**Why:** Separation of concerns, testability, reusability

**Example:**

```php
// app/Libraries/OTPService.php
namespace App\Libraries;

use App\Models\OtpLog;
use App\Models\Wallet;
use App\Libraries\MessageCentralClient;
use App\Libraries\RateLimiter;

class OTPService
{
    private $otpLog;
    private $wallet;
    private $smsClient;
    private $rateLimiter;

    public function __construct()
    {
        $this->otpLog = new OtpLog();
        $this->wallet = new Wallet();
        $this->smsClient = new MessageCentralClient();
        $this->rateLimiter = new RateLimiter();
    }

    public function sendOTP(string $mobile, string $purpose, int $admin_id): array
    {
        // Rate limit check
        if (!$this->rateLimiter->canSendOTP($mobile)) {
            return [
                'success' => false,
                'message' => 'Too many attempts. Try again later.',
                'retry_after' => $this->rateLimiter->getRetryAfter($mobile)
            ];
        }

        // Generate OTP
        $otp = $this->generateOTP();

        // Get SMS settings
        $smsSettings = $this->getSMSSettings($admin_id);

        // Start transaction
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Deduct wallet balance
            $this->wallet->deduct_balance($admin_id, $smsSettings['sms_cost']);

            // Log transaction
            $this->wallet->add_transaction([
                'cust_code' => $admin_id,
                'amount' => $smsSettings['sms_cost'],
                'purpose' => 'SMS OTP - ' . $purpose,
                'type' => 'DR'
            ]);

            // Log OTP
            $this->otpLog->create([
                'mobile' => $mobile,
                'otp' => $otp,
                'purpose' => $purpose,
                'admin_id' => $admin_id,
                'expires_at' => date('Y-m-d H:i:s', strtotime('+10 minutes'))
            ]);

            // Send SMS
            $result = $this->smsClient->sendSMS($mobile, $this->buildMessage($otp, $purpose));

            if (!$result['success']) {
                throw new \Exception('SMS sending failed');
            }

            $db->transComplete();

            return [
                'success' => true,
                'otp_id' => $result['message_id'],
                'expires_in' => 600 // seconds
            ];

        } catch (\Exception $e) {
            $db->transRollback();
            return [
                'success' => false,
                'message' => 'Failed to send OTP: ' . $e->getMessage()
            ];
        }
    }

    private function generateOTP(): string
    {
        return str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function buildMessage(string $otp, string $purpose): string
    {
        $messages = [
            'SignUp' => "OTP for SignUp is {$otp}. Don't share with anyone.",
            'ResetPassword' => "OTP for password reset is {$otp}. Valid for 10 minutes."
        ];
        return $messages[$purpose] ?? "Your OTP is {$otp}.";
    }
}
```

### Pattern 2: External API Client Library

**What:** Dedicated library for external API communication
**When:** Integrating with third-party services (MessageCentral, Expo Push, etc.)
**Why:** Isolation, testability, easy mocking, centralized error handling

**Example:**

```php
// app/Libraries/MessageCentralClient.php
namespace App\Libraries;

class MessageCentralClient
{
    private $apiKey;
    private $senderId;
    private $apiUrl;

    public function __construct()
    {
        $this->loadSettings();
    }

    private function loadSettings(): void
    {
        $db = \Config\Database::connect();
        $settings = $db->table('tbl_sms_settings')
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        $this->apiKey = $settings['api'] ?? null;
        $this->senderId = $settings['sender_id'] ?? null;
        $this->apiUrl = $settings['url'] ?? 'https://api.messagecentral.com/send';
    }

    public function sendSMS(string $mobile, string $message): array
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => 'SMS API not configured'
            ];
        }

        $postData = [
            'apikey' => $this->apiKey,
            'numbers' => $mobile,
            'sender' => $this->senderId,
            'message' => urlencode($message)
        ];

        $client = \Config\Services::curlrequest();

        try {
            $response = $client->post($this->apiUrl, [
                'form_params' => $postData,
                'timeout' => 10
            ]);

            $body = $response->getBody();
            $data = json_decode($body, true);

            // Update SMS counter
            $this->updateSMSSentCount();

            return [
                'success' => true,
                'message_id' => $data['message_id'] ?? null,
                'response' => $data
            ];

        } catch (\Exception $e) {
            log_message('error', 'MessageCentral API Error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to send SMS'
            ];
        }
    }

    private function updateSMSSentCount(): void
    {
        $db = \Config\Database::connect();
        $db->table('tbl_sms_settings')
            ->where('api', $this->apiKey)
            ->increment('sms_qty', 1);
    }
}
```

### Pattern 3: Model with setDb() for Transaction Support

**What:** Models accept database connection via setDb() method
**When:** Multiple models need to share the same transaction
**Why:** Ensures all operations use same connection for transaction integrity

**Example (from existing Wallet model):**

```php
// app/Models/OtpLog.php
namespace App\Models;

use CodeIgniter\Model;

class OtpLog extends Model
{
    protected $table = 'otp_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'mobile', 'otp', 'purpose', 'admin_id',
        'expires_at', 'verified_at', 'created_at'
    ];

    protected $useTimestamps = false;
    protected $returnType = 'array';

    private $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    /**
     * Set the database connection from controller
     * Ensures all models use same db connection within a transaction
     */
    public function setDb($db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table($this->table)->insert($data);
        return $this->db->insertID();
    }

    public function verify(string $mobile, string $otp, string $purpose, int $admin_id): bool
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table($this->table)
            ->where('mobile', $mobile)
            ->where('otp', $otp)
            ->where('purpose', $purpose)
            ->where('admin_id', $admin_id)
            ->where('verified_at', null)
            ->where('expires_at >', $now)
            ->update(['verified_at' => $now]);

        return $this->db->affectedRows() > 0;
    }

    public function isValid(string $mobile, string $otp, string $purpose, int $admin_id): bool
    {
        $now = date('Y-m-d H:i:s');

        $result = $this->db->table($this->table)
            ->where('mobile', $mobile)
            ->where('otp', $otp)
            ->where('purpose', $purpose)
            ->where('admin_id', $admin_id)
            ->where('verified_at', null)
            ->where('expires_at >', $now)
            ->countAllResults();

        return $result > 0;
    }
}
```

## Anti-Patterns to Avoid

### Anti-Pattern 1: Business Logic in Controllers

**What:** Putting OTP generation, SMS sending, wallet deduction all in controller
**Why bad:** Violates Single Responsibility Principle, hard to test, code duplication
**Instead:** Move business logic to OTPService library

**Bad Example:**

```php
// DON'T DO THIS - Business logic in controller
public function verify_mobile()
{
    $mobile = $this->request->getPost('mobile');

    // Validation
    if (empty($mobile)) {
        return $this->response->setJSON(['check' => 'failure']);
    }

    // OTP generation in controller
    $otp = rand(1111, 9999);

    // SMS sending in controller
    $message = "OTP is {$otp}";
    $this->sendSMS($mobile, $message);

    // Wallet deduction in controller
    $this->db->table('wallet')->where('admin_id', $admin_id)->update(['amount' => 'amount - 1']);

    // Logging in controller
    $this->db->table('otp_logs')->insert(['mobile' => $mobile, 'otp' => $otp]);

    return $this->response->setJSON(['check' => 'success']);
}
```

### Anti-Pattern 2: Direct External API Calls in Models

**What:** Making HTTP requests directly from Model methods
**Why bad:** Models should only handle data persistence, not external communication
**Instead:** Use dedicated Library (MessageCentralClient) for API calls

### Anti-Pattern 3: Inconsistent admin_id Scoping

**What:** Forgetting to add admin_id filter in queries
**Why bad:** Breaks multitenancy, causes data leaks between tenants
**Instead:** Always add admin_id filter, validate ownership before operations

**Bad Example:**

```php
// DON'T DO THIS - Missing admin_id filter
public function verify($mobile, $otp)
{
    return $this->db->table('otp_logs')
        ->where('mobile', $mobile)  // Missing admin_id!
        ->where('otp', $otp)
        ->get();
}
```

**Good Example:**

```php
// DO THIS - Always include admin_id
public function verify($mobile, $otp, $admin_id)
{
    return $this->db->table('otp_logs')
        ->where('mobile', $mobile)
        ->where('otp', $otp)
        ->where('admin_id', $admin_id)  // Multitenant safety
        ->get();
}
```

## Build Order and Dependencies

### Phase 1: Database Schema (Prerequisite)
**Order:** 1 (must exist first)

1. **Create otp_logs table**
   ```sql
   CREATE TABLE otp_logs (
     id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
     mobile VARCHAR(15) NOT NULL,
     otp VARCHAR(10) NOT NULL,
     purpose ENUM('SignUp', 'ResetPassword') NOT NULL,
     admin_id INT UNSIGNED NOT NULL,
     expires_at DATETIME NOT NULL,
     verified_at DATETIME NULL,
     created_at DATETIME NOT NULL,
     INDEX idx_mobile_otp (mobile, otp),
     INDEX idx_admin_expires (admin_id, expires_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
   ```

2. **Extend tbl_sms_settings table**
   ```sql
   ALTER TABLE tbl_sms_settings
   ADD COLUMN sms_cost DECIMAL(10,2) DEFAULT 0.50 AFTER sms_qty,
   ADD COLUMN admin_id INT UNSIGNED NULL AFTER id;
   ```

### Phase 2: Models (Data Access Layer)
**Order:** 2 (depends on DB schema)

1. **OtpLog Model**
   - File: `app/Models/OtpLog.php`
   - Methods: create(), verify(), isValid(), cleanupExpired()

2. **RateLimiter Model** (if using DB-based rate limiting)
   - File: `app/Models/RateLimiter.php`
   - Methods: checkLimit(), recordAttempt(), getRetryAfter()

**Dependencies:**
- OtpLog requires otp_logs table exists
- Both models follow existing pattern (see Wallet.php, Admin_model.php)

### Phase 3: Libraries (Business Logic Layer)
**Order:** 3 (depends on Models)

1. **MessageCentralClient Library**
   - File: `app/Libraries/MessageCentralClient.php`
   - Methods: sendSMS(), loadSettings(), updateCounter()
   - Dependencies: tbl_sms_settings table

2. **RateLimiter Service**
   - File: `app/Libraries/RateLimiter.php`
   - Methods: canSendOTP(), canVerifyOTP(), canResendOTP()
   - Dependencies: Cache or RateLimiter model

3. **OTPService Library**
   - File: `app/Libraries/OTPService.php`
   - Methods: sendOTP(), verifyOTP(), resendOTP()
   - Dependencies: OtpLog, Wallet, MessageCentralClient, RateLimiter

**Dependencies:**
- MessageCentralClient requires tbl_sms_settings
- RateLimiter requires cache/db storage
- OTPService requires all previous components

### Phase 4: Controllers (API Endpoints)
**Order:** 4 (depends on Libraries)

1. **Api.php modifications**
   - Modify verify_mobile() to use OTPService
   - Add verify_otp() method
   - Add resend_otp() method
   - Keep existing response format for backward compatibility

**Dependencies:**
- Requires OTPService, OtpLog models exist
- No changes to routing needed (existing /api/ routes)

### Phase 5: Testing & Integration
**Order:** 5 (depends on all components)

1. **Unit tests** (optional but recommended)
   - Test OtpLog model methods
   - Test RateLimiter logic
   - Test OTPService with mocked SMS client

2. **Integration testing**
   - Test full OTP send flow
   - Test verification flow
   - Test rate limiting
   - Test wallet deduction

3. **Mobile app integration**
   - Update mobile app to call new endpoints
   - Test with real SMS delivery

## Scalability Considerations

| Concern | At 100 users | At 10K users | At 1M users |
|---------|--------------|--------------|-------------|
| **OTP Storage** | File-based sessions OK | Database with indexes required | Partition otp_logs by admin_id/date |
| **Rate Limiting** | Database counter | Redis cache | Redis cluster with keys per admin_id |
| **SMS Sending** | Synchronous HTTP OK | Queue system recommended | Dedicated SMS worker pool |
| **Wallet Load** | Direct DB queries | Add caching layer | Separate wallet service microservice |
| **API Response** | <100ms | <200ms with queue | <500ms with async processing |

### Recommendations by Scale:

**Small Scale (<1K users):**
- Use existing database for otp_logs
- Use database for rate limiting counters
- Synchronous SMS sending
- No caching needed

**Medium Scale (1K-100K users):**
- Add indexes to otp_logs (mobile, expires_at, admin_id)
- Use Redis for rate limiting
- Consider job queue for SMS sending
- Cache SMS settings in memory

**Large Scale (100K+ users):**
- Partition otp_logs by date or admin_id
- Redis cluster for rate limiting
- Implement async SMS queue with workers
- Dedicated SMS gateway service
- Separate read replicas for wallet balance checks

## Security Considerations

### 1. OTP Security
- **Expiration:** OTPs expire after 10 minutes
- **Single use:** Mark OTP as used after verification
- **Attempts limit:** Max 3 failed attempts per mobile per hour
- **Resend limit:** Max 3 resends per hour

### 2. Multitenancy Isolation
- **admin_id filtering:** All queries include admin_id
- **Ownership validation:** Verify customer belongs to admin_id before operations
- **Wallet isolation:** Deduct SMS costs from admin's wallet, not customer's

### 3. Rate Limiting Strategy
```php
// Recommended rate limits (configurable)
define('MAX_OTP_PER_HOUR', 3);
define('MAX_VERIFY_ATTEMPTS', 5);
define('OTP_EXPIRY_MINUTES', 10);

// Rate limit keys format: "otp:{mobile}:{action}:{hour}"
```

### 4. Input Validation
- **Mobile format:** Validate phone number format (10 digits)
- **Purpose whitelist:** Only allow 'SignUp' or 'ResetPassword'
- **OTP format:** Only accept 4-digit numeric codes

## Multitenancy Integration

The OTP system must integrate seamlessly with the existing multitenant architecture:

### admin_id Propagation

All OTP operations must include `admin_id` parameter:

```php
// In Controller
$admin_id = getAdminIdFromClientId(CLIENT_ID);

// Pass to all service methods
$result = $this->otpService->sendOTP($mobile, $purpose, $admin_id);
$verified = $this->otpLog->verify($mobile, $otp, $purpose, $admin_id);
```

### Wallet Integration Pattern

SMS costs should be deducted from the **admin's wallet**, not the customer's:

```php
// Correct: Admin pays for SMS
$this->wallet->deduct_balance($admin_id, $sms_cost);

// Transaction record includes admin_id
$this->wallet->add_transaction([
    'cust_code' => $admin_id,  // Admin is the "customer" for SMS costs
    'amount' => $sms_cost,
    'purpose' => 'SMS OTP - SignUp',
    'type' => 'DR',
    'admin_id' => $admin_id
]);
```

### Data Isolation

All queries must include admin_id filter:

```php
// otp_logs queries
->where('admin_id', $admin_id)

// wallet queries (for admin's balance)
->where('cust_code', $admin_id)  // admin_id stored as cust_code for admin wallet
```

## Configuration Management

### SMS Settings Configuration

Extend `tbl_sms_settings` table with OTP-specific settings:

```php
// Recommended additional columns
ALTER TABLE tbl_sms_settings
ADD COLUMN otp_enabled BOOLEAN DEFAULT TRUE,
ADD COLUMN otp_expiry_minutes INT DEFAULT 10,
ADD COLUMN max_otp_per_hour INT DEFAULT 3,
ADD COLUMN otp_message_template VARCHAR(255) DEFAULT 'Your OTP is {OTP}. Valid for {EXPIRY} minutes.';
```

### Environment-Based Configuration

```php
// app/Config/Otp.php (new config file)
namespace Config;

class Otp extends \CodeIgniter\Config\BaseConfig
{
    public $otpLength = 4;
    public $otpExpiryMinutes = 10;
    public $maxAttemptsPerHour = 3;
    public $maxVerifyAttempts = 5;
    public $enableRateLimit = true;
    public $rateLimitDriver = 'database'; // or 'redis'
    public $testMode = false; // Bypass SMS in test mode
}
```

## Error Handling Strategy

### Exception Categories

1. **Validation Errors (400)**
   - Invalid mobile format
   - Missing required fields
   - Invalid purpose

2. **Rate Limit Errors (429)**
   - Too many OTP requests
   - Too many verify attempts
   - Include retry_after header

3. **Business Logic Errors (422)**
   - Mobile already exists (for SignUp)
   - Mobile not found (for ResetPassword)
   - OTP expired or invalid

4. **System Errors (500)**
   - SMS API failure
   - Database connection error
   - Wallet deduction failure

### Error Response Format

```php
// Consistent error format
{
  "check": "failure",
  "message": "Error description",
  "error_code": "RATE_LIMIT_EXCEEDED",
  "retry_after": 3600,  // seconds (for rate limits)
  "details": {}  // Additional context
}
```

## Monitoring and Logging

### Key Metrics to Track

1. **OTP Send Metrics**
   - Total OTPs sent per day
   - Success rate (SMS delivery)
   - Failed sends by reason

2. **OTP Verification Metrics**
   - Verification success rate
   - Failed verifications (expired, invalid)
   - Average time to verify

3. **Security Metrics**
   - Rate limit violations
   - Suspicious activity patterns
   - Admin-wise OTP usage

### Log Strategy

```php
// Use CodeIgniter's logging
log_message('info', "OTP sent to {$mobile} for {$purpose}");
log_message('error', "SMS API failed: {$error}");
log_message('notice', "Rate limit exceeded for {$mobile}");

// Database logging for audit trail
// otp_logs table already provides audit trail
```

## Sources

### HIGH Confidence (Official Documentation)
- [Services — CodeIgniter 4.6.4 documentation](https://codeigniter4.github.io/userguide/concepts/services.html) - Official CI4 Services pattern
- [Library Reference — CodeIgniter 4.6.4 documentation](https://codeigniter.com/user_guide/libraries/index.html) - Libraries architecture

### MEDIUM Confidence (Verified Best Practices)
- [Adding Managers to Your CodeIgniter 4 Applications](https://michalsn.dev/posts/beyond-mvc-managers-in-codeigniter/) - Service layer pattern for CI4
- [Best Practices for Using CodeIgniter as Frontend](https://dev.to/yusdirman/best-practices-for-using-codeigniter-as-frontend-with-an-expandable-multi-platform-backend-4dbh) - Layered architecture recommendation
- [Codeigniter 4 - Why is it not recommended to use services in models](https://stackoverflow.com/questions/77383388/codeigniter-4-why-is-it-not-recommended-to-use-services-in-models-and-librarie) - Service usage best practices

### LOW Confidence (Requires Verification)
- [MessageCentral API Documentation](https://www.messagecentral.com/product/message-now/api) - API endpoints (needs verification of exact implementation)
- [Handling Rate Limiting in PHP](https://medium.com/@annxsa/handling-rate-limiting-and-api-throttling-in-php-applications-best-practices-for-scaling-abuse-22804df28af9) - General rate limiting patterns
- [How to Implement Rate Limiting in PHP](https://dev.to/patoliyainfotech/how-to-implement-rate-limiting-in-php-to-prevent-abuse-4id2) - Implementation strategies

### Existing Codebase Analysis
- `/app/Controllers/Api.php` - Existing OTP send implementation (lines 75-150)
- `/app/Models/Wallet.php` - Transaction pattern with setDb() support
- `/app/Helpers/user_helper.php` - Notification and helper function patterns
- `/app/Libraries/LegacyConfig.php` - Configuration loading pattern
