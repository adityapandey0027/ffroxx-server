# Multitenancy Security Fixes - Method by Method

## Overview

This document lists every API method that requires admin_id filtering to ensure proper multitenant isolation. Each method includes:
- Why it needs admin_id filtering
- The vulnerability scenario
- Minimal fix required

---

## CRITICAL PRIORITY METHODS

### 1. customer_info($mobile)

**Location:** `app/Controllers/Api.php` (Line ~555)

**Current Code:**
```php
public function customer_info($mobile)
{
    $query = $this->db->table('customers')
        ->select('customers.id, customers.cust_code, full_name, mobile, amount')
        ->where('mobile', $mobile)
        ->join('wallet', 'customers.cust_code = wallet.cust_code', 'inner')
        ->get();
    // ... returns customer data
}
```

**Why admin_id is needed:**
- This method accepts mobile number as a URL parameter (no authentication required)
- A customer from Admin A can query ANY mobile number
- If same mobile exists under Admin B, returns Admin B's customer data
- Exposes: cust_code, full_name, wallet balance

**Attack Scenario:**
```
1. Customer under Admin A calls: GET /api/customer_info/9876543210
2. If mobile 9876543210 exists under Admin B
3. Returns Admin B's customer details including wallet balance
4. Customer A now knows Customer B's financial status
```

**Minimal Fix:**
```php
public function customer_info($mobile)
{
    $admin_id = getAdminIdFromClientId(CLIENT_ID);

    $query = $this->db->table('customers')
        ->select('customers.id, customers.cust_code, full_name, mobile, amount')
        ->where('mobile', $mobile)
        ->where('customers.admin_id', $admin_id)  // ✅ ADD THIS LINE
        ->join('wallet', 'customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
        ->get();

    $result = $query->getRowArray();

    if (!$result) {
        $response = array(
            'check' => $this->CHECK_TYPE_FAILURE,
            'message' => 'Customer not found'
        );
        return $this->response->setJSON($response)->setStatusCode(404);
    }

    $response = array(
        'check' => $this->CHECK_TYPE_SUCCESS,
        'data' => $result
    );
    return $this->response->setJSON($response);
}
```

---

### 2. account_info($cust_code)

**Location:** `app/Controllers/Api.php` (Line ~935)

**Current Code:**
```php
public function account_info($cust_code)
{
    $query = $this->db->table('customers')
        ->select('acc_number, bank_name, ifsc_code, branch, ac_holder, paytm_number, gpay_number, phonepay_number, upi, full_name, is_deleted')
        ->where('cust_code', $cust_code)
        ->get();
    // ... returns bank details, UPI IDs
}
```

**Why admin_id is needed:**
- Returns sensitive banking information (account number, IFSC, UPI IDs)
- No validation that cust_code belongs to current admin
- If same cust_code exists under multiple admins, returns wrong data
- Critical data exposure vulnerability

**Attack Scenario:**
```
1. Customer under Admin A has cust_code = 'CUST000123'
2. Customer under Admin B also has cust_code = 'CUST000123'
3. Customer A calls: GET /api/account_info/CUST000123
4. Returns bank details for whichever customer the database finds first
5. Could be Admin B's customer's bank details
```

**Minimal Fix:**
```php
public function account_info($cust_code)
{
    $admin_id = getAdminIdFromClientId(CLIENT_ID);

    // First validate ownership
    $customer = $this->db->table('customers')
        ->select('id')
        ->where('cust_code', $cust_code)
        ->where('admin_id', $admin_id)  // ✅ ADD THIS LINE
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
        ->where('admin_id', $admin_id)  // ✅ ADD THIS LINE
        ->get();

    $result = $query->getRowArray();
    // ... rest of method
}
```

---

### 3. edit_account()

**Location:** `app/Controllers/Api.php` (Line ~949)

**Current Code:**
```php
public function edit_account()
{
    $cust_code = $this->request->getPost('cust_code');
    // ... validation code ...

    $customer = $this->db->table('customers')
        ->select('id')
        ->where('cust_code', $cust_code)
        ->get()
        ->getRowArray();

    // ... perform update ...
    $this->db->table('customers')->where('cust_code', $cust_code)->update($set);
}
```

**Why admin_id is needed:**
- Allows modifying customer account details (password, bank info, UPI)
- No validation that cust_code belongs to current admin before update
- Could allow cross-admin account takeover
- Attacker could modify another admin's customer's password

**Attack Scenario:**
```
1. Hacker under Admin A guesses cust_code 'CUST000999' exists under Admin B
2. Hacker sends POST to /api/edit_account with:
   - cust_code: CUST000999
   - password: new_hacker_password
3. Admin B's customer password gets changed
4. Hacker can now login as Admin B's customer
```

**Minimal Fix:**
```php
public function edit_account()
{
    $cust_code = $this->request->getPost('cust_code');
    $admin_id = getAdminIdFromClientId(CLIENT_ID);

    // Validate ownership FIRST
    $customer = $this->db->table('customers')
        ->select('id')
        ->where('cust_code', $cust_code)
        ->where('admin_id', $admin_id)  // ✅ ADD THIS LINE
        ->get()
        ->getRowArray();

    if (!$customer) {
        $response = array(
            'check' => $this->CHECK_TYPE_FAILURE,
            'message' => 'Customer not found'
        );
        return $this->response->setJSON($response)->setStatusCode(404);
    }

    // ... existing validation code ...

    // Perform update WITH admin_id filter
    $this->db->table('customers')
        ->where('cust_code', $cust_code)
        ->where('admin_id', $admin_id)  // ✅ ADD THIS LINE
        ->update($set);

    // ... rest of method
}
```

---

### 4. wallet_balance($cust_code)

**Location:** `app/Controllers/Api.php` (Line ~570)

**Current Code:**
```php
public function wallet_balance($cust_code)
{
    $wallet = new Wallet();
    $amount = $wallet->get_balance($cust_code);  // No admin_id check
    return $this->response->setJSON($amount);
}
```

**Why admin_id is needed:**
- Wallet model only filters by cust_code, not admin_id
- If same cust_code exists under multiple admins, returns wrong balance
- Customer could see balance from different admin's customer
- Financial data exposure

**Attack Scenario:**
```
1. Customer under Admin A: cust_code='CUST001', balance=1000
2. Customer under Admin B: cust_code='CUST001', balance=50000
3. Customer A calls: GET /api/wallet_balance/CUST001
4. Returns 50000 (Admin B's balance) or 1000 - unpredictable
5. Customer A sees wrong balance
```

**Minimal Fix (in Api.php):**
```php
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
    $amount = $wallet->get_balance($cust_code, $admin_id);  // ✅ PASS admin_id

    $response = array(
        'check' => $this->CHECK_TYPE_SUCCESS,
        'data' => ['cust_code' => $cust_code, 'amount' => $amount]
    );
    return $this->response->setJSON($response);
}
```

**Minimal Fix (in app/Models/Wallet.php):**
```php
public function get_balance($cust_code, $admin_id = null)
{
    $conditions = array('cust_code' => $cust_code);

    if ($admin_id !== null) {
        $conditions['admin_id'] = $admin_id;  // ✅ ADD THIS
    }

    $query = $this->db->table('wallet')
        ->select('amount')
        ->where($conditions)
        ->get();

    $result = $query->getRowArray();
    return $result ? $result['amount'] : 0;
}
```

---

### 5. deposit_request()

**Location:** `app/Controllers/Api.php` (Line ~742)

**Current Code:**
```php
public function deposit_request()
{
    $cust_code = $this->request->getPost('cust_code');
    // ... validation ...

    $data = array(
        'cust_code' => $cust_code,
        'txn_ref_id' => $txn_ref_id,
        'amount' => $amount,
        'type' => $txn_mode,
        'requested_on' => date('Y-m-d H:i:s')
    );
    $this->db->table('add_money')->insert($data);
}
```

**Why admin_id is needed:**
- Creates deposit records without admin_id
- When Admin A views deposit requests, sees Admin B's deposits too
- Data mixing across tenants
- Cannot distinguish which admin's customer made the deposit

**Attack Scenario:**
```
1. Customer under Admin A deposits 10000
2. Customer under Admin B with same cust_code deposits 5000
3. Admin A views deposit requests
4. Sees both deposits mixed together - no way to identify
5. Admin might approve wrong deposit
```

**Minimal Fix:**
```php
public function deposit_request()
{
    $cust_code = $this->request->getPost('cust_code');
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

    // ... existing validation code ...

    $data = array(
        'cust_code' => $cust_code,
        'txn_ref_id' => $txn_ref_id,
        'amount' => $amount,
        'type' => $txn_mode,
        'requested_on' => date('Y-m-d H:i:s'),
        'admin_id' => $admin_id  // ✅ ADD THIS LINE
    );
    $this->db->table('add_money')->insert($data);

    // ... rest of method
}
```

**Database Migration Required:**
```sql
ALTER TABLE add_money ADD COLUMN admin_id INT NULL AFTER cust_code;
```

---

### 6. deposit_history($cust_code)

**Location:** `app/Controllers/Api.php` (Line ~789)

**Current Code:**
```php
public function deposit_history($cust_code)
{
    $sql = "
    SELECT id, txn_ref_id, amount, requested_on, status
    FROM add_money
    WHERE cust_code = ? AND DATE(requested_on) BETWEEN ? AND ?
    ORDER BY requested_on DESC";
    // No admin_id filter
}
```

**Why admin_id is needed:**
- Returns deposit history without filtering by admin_id
- If same cust_code exists under multiple admins, returns mixed history
- Customer sees deposits from different admin
- Privacy and data isolation issue

**Attack Scenario:**
```
1. Customer under Admin A: cust_code='CUST001', 3 deposits
2. Customer under Admin B: cust_code='CUST001', 5 deposits
3. Customer A calls: GET /api/deposit_history/CUST001
4. Returns all 8 deposits mixed together
5. Customer A sees Admin B's customer's deposit history
```

**Minimal Fix:**
```php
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

    $from_date = $this->request->getGet('from_date');
    $to_date = $this->request->getGet('to_date');

    $sql = "
    SELECT id, txn_ref_id, amount, requested_on, status
    FROM add_money
    WHERE cust_code = ? AND admin_id = ? AND DATE(requested_on) BETWEEN ? AND ?
    ORDER BY requested_on DESC";

    $query = $this->db->query($sql, [$cust_code, $admin_id, $from_date, $to_date]);
    // ... rest of method
}
```

---

### 7. withdraw_request()

**Location:** `app/Controllers/Api.php` (Line ~842)

**Current Code:**
```php
public function withdraw_request()
{
    $cust_code = $this->request->getPost('cust_code');
    // ... validation ...

    $data = array(
        'cust_code' => $cust_code,
        'amount' => $amount,
        'requested_on' => date('Y-m-d H:i:s')
    );
    $this->db->table('withdraw_money')->insert($data);
}
```

**Why admin_id is needed:**
- Creates withdrawal records without admin_id
- Same issue as deposit_request - data mixing
- Admins cannot identify which withdrawal belongs to their customer
- Could lead to approving wrong withdrawals

**Attack Scenario:**
```
1. Customer under Admin A requests withdrawal of 5000
2. Customer under Admin B with same cust_code requests withdrawal of 10000
3. Admin A sees two withdrawal requests for same cust_code
4. Cannot determine which is their customer's request
5. Might approve wrong amount
```

**Minimal Fix:**
```php
public function withdraw_request()
{
    $cust_code = $this->request->getPost('cust_code');
    $admin_id = getAdminIdFromClientId(CLIENT_ID);

    // Validate ownership
    $customer = $this->db->table('customers')
        ->select('id, amount')
        ->where('cust_code', $cust_code)
        ->where('admin_id', $admin_id)
        ->join('wallet', 'customers.cust_code = wallet.cust_code AND wallet.admin_id = ' . $this->db->escape($admin_id), 'inner')
        ->get()
        ->getRowArray();

    if (!$customer) {
        $response = array(
            'check' => $this->CHECK_TYPE_FAILURE,
            'message' => 'Customer not found'
        );
        return $this->response->setJSON($response)->setStatusCode(404);
    }

    // ... existing validation code ...

    $data = array(
        'cust_code' => $cust_code,
        'amount' => $amount,
        'requested_on' => date('Y-m-d H:i:s'),
        'admin_id' => $admin_id  // ✅ ADD THIS LINE
    );
    $this->db->table('withdraw_money')->insert($data);

    // ... rest of method
}
```

**Database Migration Required:**
```sql
ALTER TABLE withdraw_money ADD COLUMN admin_id INT NULL AFTER cust_code;
```

---

### 8. withdraw_history($cust_code)

**Location:** `app/Controllers/Api.php` (Line ~884)

**Current Code:**
```php
public function withdraw_history($cust_code)
{
    $sql = "
    SELECT id, txn_ref_id, amount, requested_on, status
    FROM withdraw_money
    WHERE cust_code = ? AND DATE(requested_on) BETWEEN ? AND ?
    ORDER BY requested_on DESC";
}
```

**Why admin_id is needed:**
- Same issue as deposit_history
- Returns mixed withdrawal history across admins
- Privacy violation

**Minimal Fix:**
```php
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

    $from_date = $this->request->getGet('from_date');
    $to_date = $this->request->getGet('to_date');

    $sql = "
    SELECT id, txn_ref_id, amount, requested_on, status
    FROM withdraw_money
    WHERE cust_code = ? AND admin_id = ? AND DATE(requested_on) BETWEEN ? AND ?
    ORDER BY requested_on DESC";

    $query = $this->db->query($sql, [$cust_code, $admin_id, $from_date, $to_date]);
    // ... rest of method
}
```

---

## HIGH PRIORITY METHODS

### 9. trans()

**Location:** `app/Controllers/Api.php` (Line ~1465)

**Current Code:**
```php
public function trans()
{
    $cust_code = $this->request->getGet('cust_code');
    $query = $this->db->table('wallet_trans')
        ->select('*')
        ->where('cust_code', $cust_code)
        ->where('txn_reference IS NOT NULL')
        ->get();
}
```

**Why admin_id is needed:**
- Returns transaction history without admin_id filter
- wallet_trans table has admin_id column but it's not used
- Customer can see transactions from other admins

**Minimal Fix:**
```php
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
        ->where('admin_id', $admin_id)  // ✅ ADD THIS
        ->where('txn_reference IS NOT NULL')
        ->get();

    // ... rest of method
}
```

---

### 10. transactions()

**Location:** `app/Controllers/Api.php` (Line ~1487)

**Current Code:**
```php
public function transactions()
{
    $cust_code = $this->request->getGet('cust_code');
    $query = $this->db->table('wallet_trans')
        ->select('id, trans_code, amount, type, purpose, created_on')
        ->where('cust_code', $cust_code)
        ->get();
}
```

**Why admin_id is needed:**
- Same as trans() - returns mixed transaction history
- Financial data exposure

**Minimal Fix:**
```php
public function transactions()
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
        ->select('id, trans_code, amount, type, purpose, created_on')
        ->where('cust_code', $cust_code)
        ->where('admin_id', $admin_id)  // ✅ ADD THIS
        ->get();

    // ... rest of method
}
```

---

### 11. new_transactions()

**Location:** `app/Controllers/Api.php` (Line ~1507)

**Current Code:**
```php
public function new_transactions()
{
    $cust_code = $this->request->getPost('cust_code');
    $from_date = $this->request->getPost('from_date');
    $to_date = $this->request->getPost('to_date');

    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? AND DATE(w_t.created_on) BETWEEN ? AND ?
            ORDER BY w_t.created_on ASC";
}
```

**Why admin_id is needed:**
- Complex transaction query with game details
- Returns transactions from all admins
- Exposes betting patterns across tenants

**Minimal Fix:**
```php
public function new_transactions()
{
    $cust_code = $this->request->getPost('cust_code');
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

    $from_date = $this->request->getPost('from_date');
    $to_date = $this->request->getPost('to_date');

    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? AND w_t.admin_id = ? AND DATE(w_t.created_on) BETWEEN ? AND ?
            ORDER BY w_t.created_on ASC";

    $query = $this->db->query($sql, [$cust_code, $admin_id, $from_date, $to_date]);
    // ... rest of method
}
```

---

### 12. modified_transactions()

**Location:** `app/Controllers/Api.php` (Line ~1654)

**Current Code:**
```php
public function modified_transactions()
{
    // Similar to new_transactions but 2-day window
    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? AND DATE(w_t.created_on) >= DATE(NOW()) - INTERVAL 2 DAY";
}
```

**Why admin_id is needed:**
- Same as new_transactions

**Minimal Fix:**
```php
public function modified_transactions()
{
    $cust_code = $this->request->getPost('cust_code');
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

    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? AND w_t.admin_id = ? AND DATE(w_t.created_on) >= DATE(NOW()) - INTERVAL 2 DAY
            ORDER BY w_t.created_on ASC";

    $query = $this->db->query($sql, [$cust_code, $admin_id]);
    // ... rest of method
}
```

---

### 13. all_transactions()

**Location:** `app/Controllers/Api.php` (Line ~1806)

**Current Code:**
```php
public function all_transactions()
{
    $cust_code = $this->request->getPost('cust_code');
    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? $dateCondition
            ORDER BY w_t.id DESC
            LIMIT ? OFFSET ?";
}
```

**Why admin_id is needed:**
- Paginated transaction history - most comprehensive view
- Returns all transactions without admin_id filter

**Minimal Fix:**
```php
public function all_transactions()
{
    $cust_code = $this->request->getPost('cust_code');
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

    $sql = "SELECT g.name AS game_name, c.id AS cat_id, c.label, w_t.*
            FROM wallet_trans AS w_t
            LEFT JOIN game AS g ON g.gcode = w_t.txn_reference
            LEFT JOIN category AS c ON g.cat_id = c.id
            WHERE w_t.cust_code = ? AND w_t.admin_id = ? $dateCondition
            ORDER BY w_t.id DESC
            LIMIT ? OFFSET ?";

    $query = $this->db->query($sql, [$cust_code, $admin_id, $limit, $offset]);
    // ... rest of method
}
```

---

### 14. bid_history()

**Location:** `app/Controllers/Api.php` (Line ~1190)

**Current Code:**
```php
public function bid_history()
{
    $cust_code = $this->request->getPost('cust_code');
    $type = $this->request->getPost('type');

    $sql = "SELECT bidding.id, bidding.type, game.name AS game_title,
                   bidding.number, bidding.amount, bidding.bid_on, bidding.status
            FROM bidding
            INNER JOIN game ON bidding.game_code = game.gcode
            WHERE bidding.cust_code = ? AND bidding.type = ?
                AND DATE(bidding.bid_on) BETWEEN ? AND ?
            ORDER BY bidding.bid_on DESC";
}
```

**Why admin_id is needed:**
- Returns bidding history across all admins
- Exposes betting patterns and amounts
- Privacy violation

**Minimal Fix:**
```php
public function bid_history()
{
    $cust_code = $this->request->getPost('cust_code');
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

    $type = $this->request->getPost('type');
    $from_date = $this->request->getPost('from_date');
    $to_date = $this->request->getPost('to_date');

    $sql = "SELECT bidding.id, bidding.type, game.name AS game_title,
                   bidding.number, bidding.amount, bidding.bid_on, bidding.status
            FROM bidding
            INNER JOIN game ON bidding.game_code = game.gcode
            WHERE bidding.cust_code = ? AND bidding.admin_id = ? AND bidding.type = ?
                AND DATE(bidding.bid_on) BETWEEN ? AND ?
            ORDER BY bidding.bid_on DESC";

    $query = $this->db->query($sql, [$cust_code, $admin_id, $type, $from_date, $to_date]);
    // ... rest of method
}
```

**Database Migration Required:**
```sql
ALTER TABLE bidding ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE bidding b SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = b.cust_code);
```

---

## MEDIUM PRIORITY METHODS

### 15. Wallet Model Methods

**Location:** `app/Models/Wallet.php`

All methods in Wallet model need admin_id parameter support:

#### get_balance()
**Current:**
```php
public function get_balance($cust_code)
{
    $conditions = array('cust_code' => $cust_code);
    $query = $this->db->table('wallet')
        ->select('amount')
        ->where($conditions)
        ->get();
}
```

**Fixed:**
```php
public function get_balance($cust_code, $admin_id = null)
{
    $conditions = array('cust_code' => $cust_code);
    if ($admin_id !== null) {
        $conditions['admin_id'] = $admin_id;
    }
    $query = $this->db->table('wallet')
        ->select('amount')
        ->where($conditions)
        ->get();

    $result = $query->getRowArray();
    return $result ? $result['amount'] : 0;
}
```

#### add_balance()
**Current:**
```php
public function add_balance($cust_code, $amount)
{
    $sql = "SELECT * FROM wallet WHERE cust_code = ? FOR UPDATE";
    $this->db->query($sql, [$cust_code]);
}
```

**Fixed:**
```php
public function add_balance($cust_code, $amount, $admin_id = null)
{
    $sql = "SELECT * FROM wallet WHERE cust_code = ?";
    $params = [$cust_code];

    if ($admin_id !== null) {
        $sql .= " AND admin_id = ?";
        $params[] = $admin_id;
    }

    $sql .= " FOR UPDATE";
    $query = $this->db->query($sql, $params);
    // ... rest of method
}
```

#### deduct_balance()
**Current:**
```php
public function deduct_balance($cust_code, $amount)
{
    $sql = "SELECT * FROM wallet WHERE cust_code = ? FOR UPDATE";
    $this->db->query($sql, [$cust_code]);
}
```

**Fixed:**
```php
public function deduct_balance($cust_code, $amount, $admin_id = null)
{
    $sql = "SELECT * FROM wallet WHERE cust_code = ?";
    $params = [$cust_code];

    if ($admin_id !== null) {
        $sql .= " AND admin_id = ?";
        $params[] = $admin_id;
    }

    $sql .= " FOR UPDATE";
    $query = $this->db->query($sql, $params);
    // ... rest of method
}
```

**Database Migration Required:**
```sql
ALTER TABLE wallet ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE wallet w SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = w.cust_code);
```

---

## DATABASE MIGRATIONS SUMMARY

Run these SQL commands to add admin_id columns to affected tables:

```sql
-- 1. Add admin_id to wallet table
ALTER TABLE wallet ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE wallet w SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = w.cust_code);
ALTER TABLE wallet MODIFY COLUMN admin_id INT NOT NULL;

-- 2. Add admin_id to add_money table
ALTER TABLE add_money ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE add_money am SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = am.cust_code);
ALTER TABLE add_money MODIFY COLUMN admin_id INT NOT NULL;

-- 3. Add admin_id to withdraw_money table
ALTER TABLE withdraw_money ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE withdraw_money wm SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = wm.cust_code);
ALTER TABLE withdraw_money MODIFY COLUMN admin_id INT NOT NULL;

-- 4. Add admin_id to bidding table
ALTER TABLE bidding ADD COLUMN admin_id INT NULL AFTER cust_code;
UPDATE bidding b SET admin_id = (SELECT admin_id FROM customers c WHERE c.cust_code = b.cust_code);
ALTER TABLE bidding MODIFY COLUMN admin_id INT NOT NULL;
```

---

## OPTIONAL: Make cust_code Globally Unique

To ensure cust_code values are unique across all admins, update the generate_customer_code method:

**Location:** `app/Controllers/Api.php` (Line ~42)

**Current:**
```php
private function generate_customer_code()
{
    $query = $this->db->table('customers')
        ->select('MAX(id) as last_id')
        ->get();

    $result = $query->getRowArray();
    $lastid = $result['last_id'] + 1;
    $code = 'CUST' . str_pad($lastid, 6, "0", STR_PAD_LEFT);
    return $code;
}
```

**Fixed:**
```php
private function generate_customer_code()
{
    $admin_id = getAdminIdFromClientId(CLIENT_ID);

    $query = $this->db->table('customers')
        ->select('MAX(id) as last_id')
        ->where('admin_id', $admin_id)  // Only count this admin's customers
        ->get();

    $result = $query->getRowArray();
    $lastid = ($result['last_id'] ?? 0) + 1;

    // Add admin prefix to ensure global uniqueness
    // Example: CUST10001, CUST20001, CUST30001
    $code = 'CUST' . $admin_id . str_pad($lastid, 4, "0", STR_PAD_LEFT);
    return $code;
}
```

**Note:** This is optional because admin_id filtering in queries provides sufficient isolation. However, globally unique cust_codes add an extra layer of safety.

---

## IMPLEMENTATION CHECKLIST

- [ ] Run database migrations (add admin_id columns)
- [ ] Fix `customer_info()` - Add admin_id filter
- [ ] Fix `account_info()` - Add admin_id validation
- [ ] Fix `edit_account()` - Add admin_id validation
- [ ] Fix `wallet_balance()` - Add admin_id validation
- [ ] Update `Wallet::get_balance()` - Add admin_id parameter
- [ ] Update `Wallet::add_balance()` - Add admin_id parameter
- [ ] Update `Wallet::deduct_balance()` - Add admin_id parameter
- [ ] Fix `deposit_request()` - Add admin_id to insert
- [ ] Fix `deposit_history()` - Add admin_id filter
- [ ] Fix `withdraw_request()` - Add admin_id to insert
- [ ] Fix `withdraw_history()` - Add admin_id filter
- [ ] Fix `trans()` - Add admin_id filter
- [ ] Fix `transactions()` - Add admin_id filter
- [ ] Fix `new_transactions()` - Add admin_id filter
- [ ] Fix `modified_transactions()` - Add admin_id filter
- [ ] Fix `all_transactions()` - Add admin_id filter
- [ ] Fix `bid_history()` - Add admin_id filter
- [ ] (Optional) Update `generate_customer_code()` for unique cust_codes
- [ ] Test all endpoints with cross-admin scenarios
