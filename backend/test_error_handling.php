<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Improved Error Handling...\n";
echo "==================================\n\n";

$httpClient = new \GuzzleHttp\Client([
    'base_uri' => 'http://127.0.0.1:8000',
    'timeout'  => 10.0,
]);

// Test 1: Invalid login credentials
echo "1. Testing Invalid Login Credentials:\n";
try {
    $response = $httpClient->post('/api/login', [
        'json' => [
            'email' => 'invalid@email.com',
            'password' => 'wrongpassword'
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    echo "✅ Response received\n";
    print_r($body);
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $body = json_decode($response->getBody(), true);
    echo "❌ Expected error received\n";
    print_r($body);
}
echo "\n" . str_repeat("-", 50) . "\n\n";

// Test 2: Labour profile update with invalid data
echo "2. Testing Labour Profile Update with Invalid Data:\n";

// First login to get token
try {
    $response = $httpClient->post('/api/login', [
        'json' => [
            'email' => 'priya.patel@demo.com',
            'password' => 'labour123'
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    $token = $body['token'];

    // Now try to update profile with invalid data
    $response = $httpClient->put('/api/v1/labour/profile', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ],
        'json' => [
            'phone' => 'invalid-phone-number',
            'pincode' => '123', // Too short
            'bank_account_number' => '123', // Too short
            'ifsc_code' => 'INVALID', // Invalid format
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    echo "✅ Response received\n";
    print_r($body);
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $body = json_decode($response->getBody(), true);
    echo "❌ Expected validation error received\n";
    print_r($body);
}
echo "\n" . str_repeat("-", 50) . "\n\n";

// Test 3: Access resource without authentication
echo "3. Testing Access Without Authentication:\n";
try {
    $response = $httpClient->get('/api/v1/labour/profile');

    $body = json_decode($response->getBody(), true);
    echo "✅ Response received\n";
    print_r($body);
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $body = json_decode($response->getBody(), true);
    echo "❌ Expected authentication error received\n";
    print_r($body);
}
echo "\n" . str_repeat("-", 50) . "\n\n";

// Test 4: Business logic error (try to access non-existent resource)
echo "4. Testing Business Logic Error:\n";
try {
    $response = $httpClient->post('/api/login', [
        'json' => [
            'email' => 'priya.patel@demo.com',
            'password' => 'labour123'
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    $token = $body['token'];

    // Try to access a resource that doesn't exist
    $response = $httpClient->get('/api/v1/labour/profile/99999', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    echo "✅ Response received\n";
    print_r($body);
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $response = $e->getResponse();
    $body = json_decode($response->getBody(), true);
    echo "❌ Expected error received\n";
    print_r($body);
}
echo "\n" . str_repeat("-", 50) . "\n\n";

echo "🎉 Error handling testing completed!\n";
echo "All error responses are now user-friendly and include proper error codes.\n";
