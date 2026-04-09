<?php
/**
 * Debug script - Direct comparison of curl requests
 */

echo "=== OTP DEBUG TEST ===\n\n";

// Hardcoded credentials (from database for admin_id 12)
$customerId = 'C-AB7CAF0ABCC24D2';
$encodedPassword = 'V29ybGRjdXBAMjAyNiM=';

echo "Customer ID: {$customerId}\n";
echo "Key: {$encodedPassword}\n\n";

// Step 1: Generate Token
echo "=== GENERATING TOKEN ===\n";
$tokenUrl = 'https://cpaas.messagecentral.com/auth/v1/authentication/token';
$tokenParams = [
    'customerId' => $customerId,
    'key' => $encodedPassword,
    'scope' => 'NEW',
    'country' => '91'
];

$tokenQueryString = http_build_query($tokenParams);
$tokenFullUrl = $tokenUrl . '?' . $tokenQueryString;

echo "Token URL: {$tokenFullUrl}\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $tokenFullUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_HEADER, true);  // Include headers in output

$tokenResponse = curl_exec($ch);
$tokenHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
curl_close($ch);

$tokenHeaders = substr($tokenResponse, 0, $headerSize);
$tokenBody = substr($tokenResponse, $headerSize);
$tokenData = json_decode($tokenBody, true);
$token = $tokenData['token'] ?? '';

echo "Token HTTP Code: {$tokenHttpCode}\n";
echo "Token Response Headers:\n{$tokenHeaders}\n";
echo "Token Body: {$tokenBody}\n";
echo "Extracted Token: {$token}\n\n";

// Step 2: Send OTP with verbose logging
echo "=== SENDING OTP (WITH VERBOSE) ===\n";

$sendUrl = 'https://cpaas.messagecentral.com/verification/v3/send';
$sendParams = [
    'countryCode' => '91',
    'flowType' => 'SMS',
    'mobileNumber' => '917001849004',
    'otpLength' => 6
];

$sendQueryString = http_build_query($sendParams);
$sendFullUrl = $sendUrl . '?' . $sendQueryString;

echo "Send URL: {$sendFullUrl}\n\n";

// Method 1: Current PHP implementation
echo "--- METHOD 1: Current PHP Code ---\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $sendFullUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'authToken: ' . $token,
    'Accept: application/json'
]);

// Enable verbose to see exact request
curl_setopt($ch, CURLOPT_VERBOSE, true);
$verboseFile = fopen('php://stdout', 'w');
curl_setopt($ch, CURLOPT_STDERR, $verboseFile);

echo "Request Headers:\n";
print_r([
    'authToken: ' . $token,
    'Accept: application/json'
]);

echo "\nSending request...\n";
$responseBody = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "\nResponse HTTP Code: {$httpCode}\n";
echo "Response Body: {$responseBody}\n\n";

// Method 2: With Content-Type header
echo "--- METHOD 2: With Content-Type Header ---\n";

$ch2 = curl_init();
curl_setopt($ch2, CURLOPT_URL, $sendFullUrl);
curl_setopt($ch2, CURLOPT_POST, true);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 15);
curl_setopt($ch2, CURLOPT_HTTPHEADER, [
    'authToken: ' . $token,
    'Accept: application/json',
    'Content-Type: application/x-www-form-urlencoded'
]);

curl_setopt($ch2, CURLOPT_VERBOSE, true);
curl_setopt($ch2, CURLOPT_STDERR, $verboseFile);

echo "\nSending request with Content-Type...\n";
$responseBody2 = curl_exec($ch2);
$httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

echo "\nResponse HTTP Code: {$httpCode2}\n";
echo "Response Body: {$responseBody2}\n\n";

// Step 3: Show equivalent curl command
echo "=== EQUIVALENT CURL COMMAND ===\n";
echo "curl -X POST '{$sendFullUrl}' \\\n";
echo "  -H 'authToken: {$token}' \\\n";
echo "  -H 'Accept: application/json' \\\n";
echo "  -H 'Content-Type: application/x-www-form-urlencoded'\n";

echo "\n=== TEST COMPLETE ===\n";
