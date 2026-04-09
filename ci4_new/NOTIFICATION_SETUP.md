# Push Notification Setup Guide for Shared Hosting (cPanel)

## Overview
Complete setup guide for the push notification system with queue-based processing, optimized for shared hosting environments.

---

## ⚙️ Dynamic Configuration (Queue vs Immediate)

**NEW:** You can now dynamically switch between queue and immediate notification modes without changing any code!

### Configuration Modes

| Mode | Behavior | Cron Needed | Speed | Reliability | Best For |
|------|----------|-------------|-------|-------------|----------|
| **Queue Mode** (`useQueue = true`) | Notifications added to queue, processed by cron | ✅ Yes | Slight delay (1-5 min) | ⭐⭐⭐ High (retries on failure) | Production, high volume |
| **Immediate Mode** (`useQueue = false`) | Sent instantly when action happens | ❌ No | Instant | ⭐⭐ Medium (no retry) | Testing, low volume |

### How to Configure

#### **Option 1: Via .env File (Recommended)**

Add to your `.env` file:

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

### Switching Modes

**To switch modes:**
1. Edit `.env` file and change `NOTIFICATION_USE_QUEUE` value
2. If switching to immediate mode: No other changes needed!
3. If switching to queue mode: Setup cron job (see Step 4 below)

**No code changes required** - all notification calls automatically use the configured mode!

### How It Works

The system uses a smart helper function `send_notifications()` that:
1. Reads the `useQueue` configuration
2. Automatically routes to queue OR immediate sending
3. Returns detailed stats about the notification process

**Example Usage:**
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

## Step 1: Set Your Secret Key

Add this line to your `.env` file (create if doesn't exist):

```
NOTIFICATION_WORKER_SECRET=your_secure_secret_key_here_123
```

**Important:** Change `your_secure_secret_key_here_123` to something secure! Use letters, numbers, and symbols.

---

## Step 2: Create Database Tables via phpMyAdmin

### Option A: Using SQL File (Recommended)

1. **Open phpMyAdmin** from cPanel
2. **Select your database** from left sidebar
3. **Click "Import" tab**
4. **Choose file:** `notification_tables.sql`
5. **Click "Go"**

### Option B: Run SQL Directly

1. **Open phpMyAdmin**
2. **Select your database**
3. **Click "SQL" tab**
4. **Paste this SQL:**

```sql
-- Create notification_queue table
CREATE TABLE IF NOT EXISTS `notification_queue` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create notification_logs table
CREATE TABLE IF NOT EXISTS `notification_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

5. **Click "Go"**

### Verify Tables Created

You should see these tables in your database:
- `notification_queue`
- `notification_logs`

---

## Step 3: Upload All Files

Upload these files/folders to your server:

**New Files to Upload:**
```
app/
├── Controllers/
│   └── NotificationWorkerWeb.php
├── Models/
│   ├── NotificationQueue.php
│   ├── NotificationLogs.php
│   └── NotificationStats.php
├── Commands/
│   ├── NotificationWorker.php
│   └── CleanupTokens.php
└── Config/
    └── Notification.php

notification_tables.sql (already used in Step 2)
```

**Modified Files to Upload:**
```
app/
├── Helpers/
│   └── user_helper.php
├── Controllers/
│   ├── Dashboard.php
│   ├── Result.php
│   └── Api.php
└── Config/
    └── Routes.php
```

---

## Step 4: Setup cPanel Cron Job

### 4.1 Create Cron Job

1. **Login to cPanel**
2. **Go to "Cron Jobs"**
3. **Add a New Cron Job**

### 4.2 Choose Frequency

- **Every 1 minute** (fastest): `* * * * *`
- **Every 5 minutes** (recommended): `*/5 * * * *`
- **Every 15 minutes** (slower): `*/15 * * * *`

### 4.3 Add Command

**IMPORTANT:** For multi-tenant systems, you MUST include the `admin_id` parameter.

Replace `YOURDOMAIN.COM`, `your_secure_secret_key_here_123`, and `YOUR_ADMIN_ID` with your actual values:

```bash
# Option 1: Using wget (most common)
wget -q -O - "https://YOURDOMAIN.COM/notification-worker/process?secret=your_secure_secret_key_here_123&admin_id=YOUR_ADMIN_ID" > /dev/null 2>&1

# Option 2: Using curl
curl -s "https://YOURDOMAIN.COM/notification-worker/process?secret=your_secure_secret_key_here_123&admin_id=YOUR_ADMIN_ID" > /dev/null 2>&1

# Option 3: Using GET with full path
/usr/bin/GET -q "https://YOURDOMAIN.COM/notification-worker/process?secret=your_secure_secret_key_here_123&admin_id=YOUR_ADMIN_ID"
```

**Example:**
```bash
*/5 * * * * wget -q -O - "https://example.com/notification-worker/process?secret=abc123xyz789&admin_id=1" > /dev/null 2>&1
```

### ⚠️ Multi-Tenant Setup

If you have multiple admins (multiple tenants), you have two options:

**Option A: Separate Cron Jobs per Admin**
```bash
*/5 * * * * wget -q -O - "https://example.com/notification-worker/process?secret=abc123&admin_id=1" > /dev/null 2>&1
*/5 * * * * wget -q -O - "https://example.com/notification-worker/process?secret=abc123&admin_id=2" > /dev/null 2>&1
```

**Option B: Single Cron Job with Script**
Create a PHP script that loops through all admins and triggers the worker for each.

### 4.4 (Optional) Add Cron Email

Check "Cron Email" option to receive email notifications when cron runs (useful for debugging).

---

## Step 5: Test the Setup

### 5.1 Test Worker Endpoint

Open this URL in your browser (replace with your admin_id):
```
https://YOURDOMAIN.COM/notification-worker/process?secret=your_secure_secret_key_here_123&admin_id=YOUR_ADMIN_ID
```

**Expected Response:**
```json
{
  "status": "success",
  "message": "No pending notifications",
  "processed": 0
}
```

**Error if admin_id missing:**
```json
{
  "status": "error",
  "message": "admin_id parameter is required"
}
```

### 5.2 Check Queue Status

```
https://YOURDOMAIN.COM/notification-worker/status?secret=your_secure_secret_key_here_123
```

**Expected Response:**
```json
{
  "status": "success",
  "queued": 0,
  "sent_today": 0,
  "failed_today": 0
}
```

### 5.3 Test Real Notification

1. **Declare a game result** from your admin panel
2. **Wait 5 minutes** (or run the worker URL manually)
3. **Check queue status** - should show items in queue
4. **Check your mobile app** - should receive notification

---

## Step 6: Optional - Weekly Token Cleanup

Add another cron job to run weekly (Sundays at midnight):

**Cron Schedule:** `0 0 * * 0`

**Note:** Cleanup endpoint not implemented yet, can skip for now.

---

## Troubleshooting

### Problem: Notifications not sending

**Solutions:**

1. **Check if cron is running:**
   - Enable "Cron Email" in cPanel to get execution reports
   - Check "Current Cron Jobs" for last run time

2. **Check queue status manually:**
   ```
   https://YOURDOMAIN.COM/notification-worker/status?secret=YOUR_KEY
   ```

3. **Run worker manually in browser:**
   ```
   https://YOURDOMAIN.COM/notification-worker/process?secret=YOUR_KEY
   ```

4. **Check error logs:**
   - cPanel > Errors > Error Log
   - Or cPanel > Metrics > Errors

5. **Check database:**
   - phpMyAdmin > `notification_queue` table
   - Look for rows with `status = 'pending'`

### Problem: "Unauthorized" error

**Solutions:**

1. **Check `.env` file exists in project root**
2. **Verify secret matches exactly:**
   - Browser URL: `?secret=abc123`
   - `.env` file: `NOTIFICATION_WORKER_SECRET=abc123`
3. **Clear cache if using OPcache:**
   - Restart PHP from cPanel > Select PHP Version > Run "Kill All Processes"

### Problem: Cron not executing

**Solutions:**

1. **Try full path to wget:**
   ```bash
   /usr/bin/wget -q -O - "https://..." > /dev/null 2>&1
   ```

2. **Find correct wget path:**
   - SSH: `which wget`
   - Or try: `/usr/local/bin/wget`

3. **Use curl instead:**
   ```bash
   /usr/bin/curl -s "https://..." > /dev/null 2>&1
   ```

4. **Test cron command in terminal first:**
   ```bash
   wget -q -O - "https://YOURDOMAIN.COM/notification-worker/status?secret=YOUR_KEY"
   ```

### Problem: Database connection errors

**Solutions:**

1. **Check `.env` database settings:**
   ```
   database.default.hostname = localhost
   database.default.database = your_db_name
   database.default.username = your_db_user
   database.default.password = your_db_password
   database.default.DBDriver = MySQLi
   ```

2. **Verify tables exist:**
   - phpMyAdmin > Check for `notification_queue` and `notification_logs`

### Problem: SQL import fails

**Solutions:**

1. **Check MySQL version:**
   - If old MySQL, change `utf8mb4` to `utf8` in SQL

2. **Remove `IF NOT EXISTS`:**
   - Edit SQL and remove `IF NOT EXISTS` if tables already exist

3. **Run one table at a time:**
   - Split SQL into two separate queries

---

## Quick Reference

| Task | Command/URL |
|------|-------------|
| **Process Queue** | `https://YOURDOMAIN.COM/notification-worker/process?secret=YOUR_KEY&admin_id=ADMIN_ID` |
| **Check Status** | `https://YOURDOMAIN.COM/notification-worker/status?secret=YOUR_KEY` |
| **Cron (5 min)** | `*/5 * * * * wget -q -O - "https://YOURDOMAIN.COM/notification-worker/process?secret=YOUR_KEY&admin_id=ADMIN_ID" > /dev/null 2>&1` |
| **Cron (1 min)** | `* * * * * wget -q -O - "https://YOURDOMAIN.COM/notification-worker/process?secret=YOUR_KEY&admin_id=ADMIN_ID" > /dev/null 2>&1` |
| **CLI Worker** | `php spark notification:worker ADMIN_ID` |

---

## How It Works

```
┌─────────────────────────────────────────────────────────────────┐
│                    NOTIFICATION FLOW                            │
└─────────────────────────────────────────────────────────────────┘

1. ADMIN DECLARES RESULT
   ↓
   Result Controller → Adds to notification_queue table
   ↓
   Status: 'pending'

2. CPANEL CRON (every 5 minutes)
   ↓
   wget https://yoursite.com/notification-worker/process
   ↓
   NotificationWorkerWeb Controller

3. WORKER PROCESSES QUEUE
   ↓
   Get pending notifications (up to 50)
   ↓
   For each notification:
   ├─ Send to Expo API
   ├─ Log to notification_logs table
   ├─ On success: Mark as 'sent'
   └─ On failure: Retry (max 3 attempts)

4. USER RECEIVES NOTIFICATION
   ↓
   Mobile app shows push notification
```

---

## Files Summary

### New Files Created (8)

| File | Purpose |
|------|---------|
| `notification_tables.sql` | SQL script for phpMyAdmin |
| `app/Controllers/NotificationWorkerWeb.php` | Web endpoint for cron jobs |
| `app/Models/NotificationQueue.php` | Queue management |
| `app/Models/NotificationLogs.php` | Delivery tracking & history |
| `app/Models/NotificationStats.php` | Statistics & monitoring |
| `app/Config/Notification.php` | Configuration settings |
| `app/Commands/NotificationWorker.php` | CLI worker (optional) |
| `app/Commands/CleanupTokens.php` | Token cleanup (optional) |

### Modified Files (5)

| File | Changes Made |
|------|--------------|
| `app/Helpers/user_helper.php` | ✅ Added error handling, return values, timeout |
| `app/Controllers/Dashboard.php` | ✅ Fixed success logic bugs, added queue support |
| `app/Controllers/Result.php` | ✅ Added queue-based notifications |
| `app/Controllers/Api.php` | ✅ Fixed race condition, added token validation |
| `app/Config/Routes.php` | ✅ Added worker routes |

---

## Security Checklist

- [ ] Changed default `NOTIFICATION_WORKER_SECRET` in `.env`
- [ ] Used strong secret key (min 16 characters, mixed case, numbers, symbols)
- [ ] Verified `.env` file is NOT accessible via web
- [ ] Added cron job (don't use GET command if secret exposed)
- [ ] Tested that unauthorized requests return 401 error

---

## Performance Tips

1. **Cron Frequency:**
   - Start with 5 minutes
   - Increase to 1 minute for faster delivery
   - Decrease to 15 minutes if server load is high

2. **Queue Processing:**
   - Default: 50 notifications per run
   - Change `$queue->getPending(50)` to adjust

3. **Database Cleanup:**
   - Archive old logs monthly
   - Delete failed notifications after 30 days

4. **Monitoring:**
   - Check `/status` endpoint daily
   - Monitor failed notification rate
   - Alert if failure rate > 10%

---

## Support

If you encounter issues:

1. Check this guide's troubleshooting section
2. Check `writable/logs/` for error logs
3. Verify all files are uploaded correctly
4. Test each endpoint in browser first
5. Check cPanel cron email outputs

---

## Version History

- **v1.0** - Initial implementation with SQL file approach for shared hosting
