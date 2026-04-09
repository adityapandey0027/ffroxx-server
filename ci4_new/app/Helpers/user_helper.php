<?php

if (!function_exists('check_authentic_user')) {
    function check_authentic_user()
    {
        $session = session();
        $user_session = $session->get('user');
        if (empty($user_session)) {
            header('Location: ' . site_url('login'));
            exit;
        }
    }
}

if (!function_exists('get_user')) {
    function get_user()
    {
        $session = session();
        $user_session = $session->get('user');
        return $user_session['id'] ?? null;
    }
}

if (!function_exists('send_notification')) {
    function send_notification($to, $title = '', $body = '')
    {
        $vars = [
            'to' => $to,
            'title' => $title,
            'body' => $body,
            'sound' => 'default'
        ];

        $headers = ["Content-Type: application/json", "Accept: application/json"];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://exp.host/--/api/v2/push/send");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($vars));  //Post Fields
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);  // Add timeout
        $server_output = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        // Check for curl errors
        if ($curl_error) {
            log_message('error', "Push notification curl error: {$curl_error}");
            return false;
        }

        // Check HTTP status code
        if ($http_code < 200 || $http_code >= 300) {
            log_message('error', "Push notification HTTP error: {$http_code}, Response: {$server_output}");
            return false;
        }

        // Parse Expo response
        $response = json_decode($server_output, true);
        if (isset($response['errors']) && !empty($response['errors'])) {
            log_message('error', "Push notification API error: " . json_encode($response['errors']));
            return false;
        }

        return true;
    }
}

if (!function_exists('send_notification_multi_device')) {
    function send_notification_multi_device($device_tokens = array(), $title = '', $body = '')
    {
        if (empty($device_tokens)) {
            return ['total' => 0, 'success' => 0, 'failed' => 0, 'failed_tokens' => []];
        }

        $chunk_device_tokens = array_chunk($device_tokens, 99);
        $stats = [
            'total' => count($device_tokens),
            'success' => 0,
            'failed' => 0,
            'failed_tokens' => []
        ];

        foreach ($chunk_device_tokens as $tokens) {
            $push_data = [];
            foreach ($tokens as $to) {
                $push_data[] = [
                    'to' => $to,
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default'
                ];
            }

            $headers = ["Content-Type: application/json", "Accept: application/json"];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://exp.host/--/api/v2/push/send");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($push_data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);  // Higher timeout for batches
            $server_output = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);

            if ($curl_error) {
                log_message('error', "Batch push curl error: {$curl_error}");
                $stats['failed'] += count($tokens);
                $stats['failed_tokens'] = array_merge($stats['failed_tokens'], $tokens);
                continue;
            }

            if ($http_code < 200 || $http_code >= 300) {
                log_message('error', "Batch push HTTP error: {$http_code}");
                $stats['failed'] += count($tokens);
                $stats['failed_tokens'] = array_merge($stats['failed_tokens'], $tokens);
                continue;
            }

            // Parse individual results from Expo
            $response = json_decode($server_output, true);
            if (isset($response['data']) && is_array($response['data'])) {
                foreach ($response['data'] as $index => $result) {
                    if (isset($result['status']) && $result['status'] === 'ok') {
                        $stats['success']++;
                    } else {
                        $stats['failed']++;
                        $stats['failed_tokens'][] = $tokens[$index];
                        // Check if token is invalid/expired
                        if (isset($result['errors'])) {
                            foreach ($result['errors'] as $error) {
                                if (strpos($error, 'DeviceNotRegistered') !== false ||
                                    strpos($error, 'InvalidCredentials') !== false) {
                                    // Mark token for cleanup
                                    $stats['invalid_tokens'][] = $tokens[$index];
                                }
                            }
                        }
                    }
                }
            } else {
                $stats['failed'] += count($tokens);
                $stats['failed_tokens'] = array_merge($stats['failed_tokens'], $tokens);
            }
        }

        return $stats;
    }
}

/**
 * Smart notification sender - automatically handles queue vs immediate sending
 * Reads from Notification config to decide which method to use
 *
 * @param array $cust_codes Array of customer codes
 * @param string $title Notification title
 * @param string $body Notification body
 * @param int|null $admin_id Admin ID for multi-tenant isolation
 * @return array Stats: ['total' => N, 'queued' => X, 'sent' => Y, 'failed' => Z]
 */
if (!function_exists('send_notifications')) {
    function send_notifications($cust_codes, $title, $body, $admin_id = null)
    {
        $config = config('Notification');
        $stats = [
            'total' => count(array_unique($cust_codes)),
            'queued' => 0,
            'sent' => 0,
            'failed' => 0,
            'mode' => $config->useQueue ? 'queue' : 'immediate'
        ];

        if (empty($cust_codes)) {
            return $stats;
        }

        // Get admin_id if not provided
        if ($admin_id === null) {
            $admin_id = defined('CLIENT_ID') ? getAdminIdFromClientId(CLIENT_ID) : null;
        }

        $cust_codes = array_unique($cust_codes);
        $notification_model = new \App\Models\Notification_model();

        if ($config->useQueue) {
            // QUEUE MODE: Add to queue for async processing
            $queue = new \App\Models\NotificationQueue();
            $stats['queued'] = $queue->addToQueue($cust_codes, $title, $body, $admin_id);

            if ($config->enableLogging) {
                log_message('info', "Queued {$stats['queued']} notifications for: {$title}");
            }
        } else {
            // IMMEDIATE MODE: Send synchronously
            foreach ($cust_codes as $cust_code) {
                $token_data = $notification_model->getUserDeviceToken($cust_code, $admin_id);
                if ($token_data && !empty($token_data->token)) {
                    $result = send_notification($token_data->token, $title, $body);
                    if ($result) {
                        $stats['sent']++;
                    } else {
                        $stats['failed']++;
                    }
                } else {
                    $stats['failed']++;
                }
            }

            if ($config->enableLogging) {
                log_message('info', "Immediately sent {$stats['sent']}/{$stats['total']} notifications for: {$title}");
            }
        }

        return $stats;
    }
}


if (!function_exists('get_file_extension')) {
    function get_file_extension($file = '')
    {
        if ($file != '') {
            $fileExt = pathinfo($file, PATHINFO_EXTENSION);
        } else {
            $fileExt = false;
        }
        return $fileExt;
    }
}

if (!function_exists('get_bradecrumb')) {
    function get_bradecrumb()
    {
        $router = service('router');
        $controller = class_basename($router->controllerName()); // Get short name
        $method = $router->methodName();

        $breadcrumb = '<ol class="breadcrumb">
                                                <li class="breadcrumb-item"><a href="javascript:void(0);">' . ucfirst($controller) . '</a></li>
                                                <li class="breadcrumb-item active" aria-current="page"><span>' . ucfirst($method) . '</span></li>
                                                </ol>';


        return $breadcrumb;
    }
}

if (!function_exists('change_date_format')) {
    function change_date_format($date, $format)
    {
        $newDate = date($format, strtotime($date));
        return $newDate;
    }
}

if (!function_exists('get_transaction_code')) {
    function get_transaction_code()
    {
        date_default_timezone_set('Asia/Kolkata');
        return 'TRANS' . abs(crc32(uniqid()));
    }
}

if (!function_exists('config_item')) {
    function config_item($key)
    {
        $config = new \App\Libraries\LegacyConfig();
        return $config->item($key);
    }
}
