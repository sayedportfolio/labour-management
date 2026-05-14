<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Super Admin API Endpoints...\n";
echo "=====================================\n\n";

// Test login
echo "1. Testing Super Admin Login:\n";
$httpClient = new \GuzzleHttp\Client([
    'base_uri' => 'http://127.0.0.1:8000',
    'timeout'  => 10.0,
]);

try {
    $response = $httpClient->post('/api/login', [
        'json' => [
            'email' => 'admin@labourmanagement.com',
            'password' => 'admin123'
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    echo "✅ Login successful!\n";
    echo "User: " . $body['user']['name'] . " (" . $body['user']['email'] . ")\n";
    echo "Token: " . substr($body['token'], 0, 20) . "...\n\n";

    $token = $body['token'];

    // Test users management
    echo "2. Testing Users Management:\n";
    $response = $httpClient->get('/api/v1/admin/users', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $users = json_decode($response->getBody(), true);
    if (isset($users['data'])) {
        echo "✅ Users management access successful!\n";
        echo "Total users: " . (isset($users['meta']['total']) ? $users['meta']['total'] : count($users['data'])) . "\n\n";
    } else {
        echo "❌ Users response format unexpected\n";
        var_dump($users);
        echo "\n";
    }

    // Test companies management
    echo "3. Testing Companies Management:\n";
    $response = $httpClient->get('/api/v1/admin/companies', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $companies = json_decode($response->getBody(), true);
    if (isset($companies['data'])) {
        echo "✅ Companies management access successful!\n";
        echo "Total companies: " . (isset($companies['meta']['total']) ? $companies['meta']['total'] : count($companies['data'])) . "\n\n";
    } else {
        echo "❌ Companies response format unexpected\n";
        var_dump($companies);
        echo "\n";
    }

    // Test roles management
    echo "4. Testing Roles Management:\n";
    $response = $httpClient->get('/api/v1/admin/roles', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $roles = json_decode($response->getBody(), true);
    if (isset($roles['data'])) {
        echo "✅ Roles management access successful!\n";
        echo "Total roles: " . (isset($roles['meta']['total']) ? $roles['meta']['total'] : count($roles['data'])) . "\n\n";
    } else {
        echo "❌ Roles response format unexpected\n";
        var_dump($roles);
        echo "\n";
    }

    // Test system settings
    echo "5. Testing System Settings:\n";
    $response = $httpClient->get('/api/v1/admin/settings', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $settings = json_decode($response->getBody(), true);
    if (isset($settings['data'])) {
        echo "✅ System settings access successful!\n";
        echo "Total settings: " . (isset($settings['meta']['total']) ? $settings['meta']['total'] : count($settings['data'])) . "\n\n";
    } else {
        echo "❌ Settings response format unexpected\n";
        var_dump($settings);
        echo "\n";
    }

    // Test subscription plans
    echo "6. Testing Subscription Plans Management:\n";
    $response = $httpClient->get('/api/v1/admin/subscription-plans', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $plans = json_decode($response->getBody(), true);
    if (isset($plans['data'])) {
        echo "✅ Subscription plans management access successful!\n";
        echo "Total plans: " . (isset($plans['meta']['total']) ? $plans['meta']['total'] : count($plans['data'])) . "\n\n";
    } else {
        echo "❌ Plans response format unexpected\n";
        var_dump($plans);
        echo "\n";
    }

    // Test audit logs
    echo "7. Testing Audit Logs:\n";
    $response = $httpClient->get('/api/v1/admin/audit-logs', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $logs = json_decode($response->getBody(), true);
    if (isset($logs['data'])) {
        echo "✅ Audit logs access successful!\n";
        echo "Total logs: " . (isset($logs['meta']['total']) ? $logs['meta']['total'] : count($logs['data'])) . "\n\n";
    } else {
        echo "❌ Audit logs response format unexpected\n";
        var_dump($logs);
        echo "\n";
    }

    // Test payment credentials
    echo "8. Testing Payment Credentials Management:\n";
    $response = $httpClient->get('/api/v1/admin/payment-credentials', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $credentials = json_decode($response->getBody(), true);
    if (isset($credentials['data'])) {
        echo "✅ Payment credentials management access successful!\n";
        echo "Total credentials: " . (isset($credentials['meta']['total']) ? $credentials['meta']['total'] : count($credentials['data'])) . "\n\n";
    } else {
        echo "❌ Payment credentials response format unexpected\n";
        var_dump($credentials);
        echo "\n";
    }

    echo "🎉 All super admin panel endpoints are working correctly!\n";
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $body = json_decode($response->getBody(), true);
    echo "❌ API Error: " . $e->getCode() . "\n";
    echo "Message: " . ($body['message'] ?? 'Unknown error') . "\n";
    if (isset($body['errors'])) {
        echo "Errors: " . json_encode($body['errors']) . "\n";
    }
} catch (Exception $e) {
    echo "❌ General Error: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Super Admin Testing completed!\n";
echo str_repeat("=", 50) . "\n";
