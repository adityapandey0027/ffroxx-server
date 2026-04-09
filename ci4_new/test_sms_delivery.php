<?php
/**
 * Test SMS Delivery - Side by side comparison
 * This will help identify why manual curl works but PHP doesn't
 */

$customerId = 'C-AB7CAF0ABCC24D2';
$encodedPassword = 'V29ybGRjdXBAMjAyNiM=';
$mobile = '917001849004'; // Already with country code

echo "=== SMS DELIVERY TEST ===\n";
echo "Target: {$mobile}\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// Step 1: Get fresh token
echo "[1] Getting fresh token...\n";
$tokenUrl = 'https://cpaas.messagecentral.com/auth/v1/authentication/token';
$tokenParams = [
    'customerId' => $customerId,
    'key' => $encodedPassword,
    'scope' => 'NEW',
    'country' => 'IN',
    'email' => 'biswanath@desuntechnology.in'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $tokenUrl . '?' . http_build_query($tokenParams));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$tokenResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
curl_close($ch);

$tokenHeaders = substr($tokenResponse, 0, $headerSize);
$tokenBody = substr($tokenResponse, $headerSize);
$token = json_decode($tokenBody, true)['token'] ?? '';

echo "Token HTTP: {$httpCode}\n";
echo "Token: " . substr($token, 0, 50) . "...\n\n";

// Step 2: Send OTP with PHP curl (EXACT same as our code)
echo "[2] Sending OTP via PHP curl...\n";
$sendUrl = 'https://cpaas.messagecentral.com/verification/v3/send';
$params = [
    'countryCode' => '91',
    'flowType' => 'SMS',
    'mobileNumber' => $mobile,
    'otpLength' => 6
];
$fullUrl = $sendUrl . '?' . http_build_query($params);

echo "URL: {$fullUrl}\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $fullUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'authToken: ' . $token,
    'Accept: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
curl_close($ch);

$responseHeaders = substr($response, 0, $headerSize);
$responseBody = substr($response, $headerSize);

echo "HTTP Code: {$httpCode}\n";
echo "Response: {$responseBody}\n\n";

$data = json_decode($responseBody, true);

// Step 3: Generate equivalent manual curl command
echo "[3] Here's the equivalent manual curl command:\n\n";
echo "curl -X POST '{$fullUrl}' \\\n";
echo "  -H 'authToken: {$token}' \\\n";
echo "  -H 'Accept: application/json'\n\n";

// Step 4: Results summary
echo "=== RESULTS ===\n";
if ($httpCode === 200 || $httpCode === 201) {
    if (isset($data['data']['verificationId'])) {
        echo "✅ API Request Successful\n";
        echo "Verification ID: " . $data['data']['verificationId'] . "\n";
        echo "Transaction ID: " . $data['data']['transactionId'] . "\n";
        echo "Message: " . $data['message'] . "\n";
        echo "\n⏳ Please check if you received SMS on {$mobile}\n";
        echo "If NOT received, there may be an issue with MessageCentral's SMS delivery for this account.\n";
    }
} else {
    echo "❌ API Request Failed\n";
    echo "HTTP Code: {$httpCode}\n";
    echo "Response: {$responseBody}\n";
}

echo "\n=== DEBUG INFO ===\n";
echo "Server IP: " . file_get_contents('https://api.ipify.org') . "\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "curl Version: " . curl_version()['version'] . "\n";
