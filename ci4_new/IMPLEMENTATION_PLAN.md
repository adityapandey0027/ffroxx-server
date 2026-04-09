# Push Notification Fix Implementation Plan

## Overview
This plan addresses all identified bugs and issues in the push notification system with proper multi-tenant isolation and security fixes.

---

## ⚙️ Dynamic Configuration System

**NEW:** The system now supports dynamic switching between queue and immediate notification modes!

### How It Works

A smart helper function `send_notifications()` automatically handles both modes:
- **Queue Mode:** Notifications are queued and processed by cron (async, reliable)
- **Immediate Mode:** Notifications are sent instantly (sync, faster but less reliable)

### Configuration Options

#### **Option 1: Via .env File (Recommended)**

```bash
#--------------------------------------------------------------------
# NOTIFICATION SETTINGS
#--------------------------------------------------------------------

# Use queue for notifications
# - true: Queue mode (async, reliable, requires cron)
# - false: Immediate mode (sync, faster, no cron needed)
NOTIFICATION_USE_QUEUE=true
```

#### **Option 2: Via Config File**

Edit `app/Config/Notification.php`:

```php
public $useQueue = true;  // Change to false for immediate mode
```

### Mode Comparison

| Mode | Behavior | Cron Needed | Speed | Reliability | Best For |
|------|----------|-------------|-------|-------------|----------|
| **Queue Mode** (`useQueue = true`) | Notifications queued, processed by cron | ✅ Yes | Slight delay | ⭐⭐⭐ High (retries) | Production, high volume |
| **Immediate Mode** (`useQueue = false`) | Sent instantly | ❌ No | Instant | ⭐⭐ Medium | Testing, low volume |

### Benefits

- **No Code Changes:** Switch modes by just changing `.env` or config
- **Backward Compatible:** Existing notification calls work in both modes
- **Smart Stats:** Returns detailed stats about sent/queued/failed notifications

### Example Usage

```php
// This single call works in BOTH modes automatically
$result = send_notifications($cust_codes, $title, $body, $admin_id);

// Result shows what actually happened:
if ($result['mode'] === 'queue') {
    echo "Queued {$result['queued']} notifications";
} else {
    echo "Sent {$result['sent']}/{$result['total']} notifications immediately";
}
```

---

## ⚠️ CRITICAL: Multi-Tenant Isolation with admin_id

**All notification tables and models include `admin_id` for proper multi-tenant data isolation.**

**This ensures:**
- Each admin's notifications are completely isolated
- Queue processing respects admin boundaries
- Notification logs maintain admin ownership
- Statistics are scoped to each admin

**Key Changes:**
- Both `notification_queue` and `notification_logs` tables include `admin_id INT(11) NOT NULL`
- `NotificationQueue::addToQueue()` requires `$admin_id` as 4th parameter
- `NotificationQueue::getPending()` accepts optional `$admin_id` parameter for filtering
- `NotificationWorkerWeb` requires `admin_id` query parameter
- `NotificationWorker` (CLI) requires `admin_id` as command line argument
- All controllers pass `authUserId()` when adding to queue
- Smart helper `send_notifications()` automatically handles admin_id

---

## ✅ COMPLETED FIXES

### Phase 1: Security & SQL Injection Fixes

#### 1.1 Fixed SQL Injection in Dashboard.php
**File:** `app/Controllers/Dashboard.php:30-50`

**Changes:**
- Changed all queries to use parameterized queries
- Variables no longer interpolated directly into SQL

**Before:**
```php
$query = $this->db->query("SELECT ... WHERE admin_id = {$admin_id}");
```

**After:**
```php
$query = $this->db->query("SELECT ... WHERE admin_id = ?", [$admin_id]);
```

#### 1.2 Fixed SQL Injection in Api.php
**File:** `app/Controllers/Api.php`

**Changes:**
- `deposit_history()` - Now uses parameterized query
- `withdraw_history()` - Now uses parameterized query

#### 1.3 Fixed SQL Injection in Approve_model.php
**File:** `app/Models/Approve_model.php:44-45`

**Changes:**
- Date filtering now uses parameterized queries instead of string interpolation

#### 1.4 Fixed SQL Injection in Result_model.php
**File:** `app/Models/Result_model.php`

**Changes:**
- `update_status()` - Refactored to accept array conditions instead of raw WHERE strings
- `update_status_for_admin()` - Refactored to accept array conditions with proper admin_id filtering

---

### Phase 2: Multi-Tenant Notification Fixes

#### 2.1 Fixed Missing admin_id in Dashboard.php
**File:** `app/Controllers/Dashboard.php:85, 119`

**Changes:**
- Both `notification()` and `sendImportantNotification()` now pass `authUserId()` to `addToQueue()`

**Before:**
```php
$queued = $queue->addToQueue($cust_codes, $title, $msg_body);
```

**After:**
```php
$queued = $queue->addToQueue($cust_codes, $title, $msg_body, authUserId());
```

#### 2.2 Fixed Missing admin_id in Result.php
**File:** `app/Controllers/Result.php:579-593`

**Changes:**
- `sendNotificationUser()` now accepts optional `$admin_id` parameter
- Defaults to `getAdminIdFromClientId(CLIENT_ID)` if not provided

#### 2.3 Fixed NotificationQueue.php
**File:** `app/Models/NotificationQueue.php`

**Changes:**
- `getPending()` now accepts optional `$admin_id` parameter
- Filters notifications by admin_id when provided
- Proper multi-tenant isolation in queue processing

#### 2.4 Fixed NotificationWorker.php (CLI)
**File:** `app/Commands/NotificationWorker.php`

**Changes:**
- Worker now requires `admin_id` as command line argument
- Usage: `php spark notification:worker [admin_id]`
- Logs now include `admin_id` for proper audit trail
- Only processes notifications for specified admin

#### 2.5 Fixed NotificationWorkerWeb.php
**File:** `app/Controllers/NotificationWorkerWeb.php`

**Changes:**
- Web endpoint now requires `admin_id` query parameter
- Returns error if admin_id is missing
- Usage: `https://yoursite.com/notification-worker/process?secret=KEY&admin_id=ID`

#### 2.6 Fixed Database Migration
**File:** `database/migrations/NotificationQueueTables.php`

**Changes:**
- Added `admin_id` column to both `notification_queue` and `notification_logs` tables
- Added `idx_admin_id` index for performance

---

### Phase 3: Feature Additions

#### 3.1 Added Deposit/Withdraw Notifications
**File:** `app/Controllers/Approve.php`

**Changes:**
- `approve_deposit()` - Sends "Deposit Approved" notification
- `reject_deposit()` - Sends "Deposit Rejected" notification
- `approve_withdraw()` - Sends "Withdrawal Approved" notification
- `approve_withdraw_action()` - Sends "Withdrawal Approved" notification
- `reject_withdraw()` - Sends "Withdrawal Rejected" notification

All notifications include proper admin_id for multi-tenant isolation.

#### 3.2 Added Multitenancy Validation in Api.php
**File:** `app/Controllers/Api.php:save_device_token()`

**Changes:**
- Now validates customer belongs to current admin's tenant
- Returns 404 if customer not found or doesn't belong to admin
- Prevents cross-tenant device token pollution

---

## Database Schema Changes

### notification_queue Table
```sql
CREATE TABLE `notification_queue` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `admin_id` INT(11) NOT NULL COMMENT 'Admin ID for multi-tenant isolation',
    `cust_code` VARCHAR(100) NOT NULL,
    `device_token` VARCHAR(255) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `body` TEXT NOT NULL,
    `status` ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    `attempts` INT(11) DEFAULT 0,
    `max_attempts` INT(11) DEFAULT 3,
    `error_message` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `sent_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_admin_id` (`admin_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_cust_code` (`cust_code`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### notification_logs Table
```sql
CREATE TABLE `notification_logs` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `admin_id` INT(11) NOT NULL COMMENT 'Admin ID for multi-tenant isolation',
    `notification_id` INT(11) NULL,
    `cust_code` VARCHAR(100) NOT NULL,
    `device_token` VARCHAR(255) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `body` TEXT NOT NULL,
    `status` ENUM('sent', 'failed') NOT NULL,
    `expo_response` TEXT NULL,
    `http_code` INT(11) NULL,
    `error_message` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_admin_id` (`admin_id`),
    INDEX `idx_cust_code` (`cust_code`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## Deployment Steps

### Step 1: Run Database SQL
**File:** `notification_multitenancy_fix.sql`

**If tables don't exist:**
- Run the CREATE TABLE statements

**If tables already exist:**
- Run the ALTER TABLE statements to add admin_id column
- Add indexes for performance

### Step 2: Upload Updated Files

**Updated Controllers:**
- `app/Controllers/Dashboard.php`
- `app/Controllers/Result.php`
- `app/Controllers/Approve.php`
- `app/Controllers/Api.php`
- `app/Controllers/NotificationWorkerWeb.php`

**Updated Models:**
- `app/Models/NotificationQueue.php`
- `app/Models/Result_model.php`
- `app/Models/Approve_model.php`

**Updated Commands:**
- `app/Commands/NotificationWorker.php`

**Updated Migration:**
- `database/migrations/NotificationQueueTables.php`

### Step 3: Update Cron Jobs

**Old (without admin_id):**
```bash
*/5 * * * * wget -q -O - "https://example.com/notification-worker/process?secret=KEY" > /dev/null 2>&1
```

**New (with admin_id):**
```bash
*/5 * * * * wget -q -O - "https://example.com/notification-worker/process?secret=KEY&admin_id=1" > /dev/null 2>&1
```

For multi-tenant systems, create separate cron jobs per admin or use a wrapper script.

### Step 4: Verify Installation

1. Test worker endpoint with admin_id:
   ```
   https://YOURDOMAIN.COM/notification-worker/process?secret=YOUR_KEY&admin_id=YOUR_ADMIN_ID
   ```

2. Declare a game result and verify notification is queued with admin_id

3. Check database:
   ```sql
   SELECT * FROM notification_queue WHERE admin_id = YOUR_ADMIN_ID;
   ```

4. Wait for cron to run or trigger worker manually

5. Verify notification was sent and logged with admin_id

---

## Testing Checklist

- [ ] SQL tables created/updated with admin_id column
- [ ] Dashboard notifications work with admin_id
- [ ] Result publish/edit sends notifications with admin_id
- [ ] Deposit approval/rejection sends notifications
- [ ] Withdraw approval/rejection sends notifications
- [ ] Worker processes only admin-specific notifications
- [ ] CLI worker requires admin_id parameter
- [ ] Web worker requires admin_id query parameter
- [ ] Device token validation checks admin_id
- [ ] No SQL injection vulnerabilities remain
- [ ] Multi-tenant isolation working correctly

---

## Security Improvements Summary

| Issue | Severity | Status |
|-------|----------|--------|
| Missing admin_id in notifications | CRITICAL | ✅ Fixed |
| SQL injection in Dashboard.php | CRITICAL | ✅ Fixed |
| SQL injection in Api.php | CRITICAL | ✅ Fixed |
| SQL injection in Approve_model.php | HIGH | ✅ Fixed |
| SQL injection in Result_model.php | HIGH | ✅ Fixed |
| Missing admin_id filter in worker | CRITICAL | ✅ Fixed |
| Cross-tenant data access | CRITICAL | ✅ Fixed |
| Missing deposit/withdraw notifications | HIGH | ✅ Fixed |
| No device token multitenancy check | MEDIUM | ✅ Fixed |

---

## Rollback Plan

If issues occur after deployment:

1. **Disable workers temporarily** by removing admin_id from old cron jobs
2. **Restore backup of notification tables** (before admin_id was added)
3. **Revert code changes** using git
4. **Re-deploy original code**

The system is backward compatible - if admin_id is missing, notifications will fail gracefully with logged errors.
