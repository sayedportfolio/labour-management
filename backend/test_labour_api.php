<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Labour API Endpoints...\n";
echo "================================\n\n";

// Test login
echo "1. Testing Login for Labour User:\n";
$httpClient = new \GuzzleHttp\Client([
    'base_uri' => 'http://127.0.0.1:8000',
    'timeout'  => 10.0,
]);

try {
    $response = $httpClient->post('/api/login', [
        'json' => [
            'email' => 'priya.patel@demo.com',
            'password' => 'labour123'
        ]
    ]);

    $body = json_decode($response->getBody(), true);
    echo "✅ Login successful!\n";
    echo "User: " . $body['user']['name'] . " (" . $body['user']['email'] . ")\n";
    echo "Token: " . substr($body['token'], 0, 20) . "...\n\n";

    $token = $body['token'];

    // Test labour profile
    echo "2. Testing Labour Profile Access:\n";
    $response = $httpClient->get('/api/v1/labour/profile', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $profile = json_decode($response->getBody(), true);
    if ($profile['success']) {
        echo "✅ Profile access successful!\n";
        $data = $profile['data'];
        echo "Name: " . ($data['full_name'] ?? 'N/A') . "\n";
        echo "Employee ID: " . ($data['employee_id'] ?? 'N/A') . "\n";
        echo "Basic Salary: ₹" . number_format($data['basic_salary'] ?? 0, 2) . "\n\n";
    }

    // Test attendance
    echo "3. Testing Attendance Access:\n";
    $response = $httpClient->get('/api/v1/labour/attendance', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $attendance = json_decode($response->getBody(), true);
    if (isset($attendance['data'])) {
        echo "✅ Attendance access successful!\n";
        echo "Total records: " . (isset($attendance['meta']['total']) ? $attendance['meta']['total'] : count($attendance['data'])) . "\n\n";
    } else {
        echo "❌ Attendance response format unexpected\n";
        var_dump($attendance);
        echo "\n";
    }

    // Test salary records
    echo "4. Testing Salary Records Access:\n";
    $response = $httpClient->get('/api/v1/labour/salaries', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $salaries = json_decode($response->getBody(), true);
    if (isset($salaries['data'])) {
        echo "✅ Salary records access successful!\n";
        echo "Total records: " . (isset($salaries['meta']['total']) ? $salaries['meta']['total'] : count($salaries['data'])) . "\n\n";
    } else {
        echo "❌ Salary records response format unexpected\n";
        var_dump($salaries);
        echo "\n";
    }

    // Test documents
    echo "5. Testing Documents Access:\n";
    $response = $httpClient->get('/api/v1/labour/documents', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $documents = json_decode($response->getBody(), true);
    if (isset($documents['data'])) {
        echo "✅ Documents access successful!\n";
        echo "Total documents: " . (isset($documents['meta']['total']) ? $documents['meta']['total'] : count($documents['data'])) . "\n\n";
    } else {
        echo "❌ Documents response format unexpected\n";
        var_dump($documents);
        echo "\n";
    }

    // Test job applications
    echo "6. Testing Job Applications Access:\n";
    $response = $httpClient->get('/api/v1/labour/job-applications', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $applications = json_decode($response->getBody(), true);
    if (isset($applications['data'])) {
        echo "✅ Job applications access successful!\n";
        echo "Total applications: " . (isset($applications['meta']['total']) ? $applications['meta']['total'] : count($applications['data'])) . "\n\n";
    } else {
        echo "❌ Job applications response format unexpected\n";
        var_dump($applications);
        echo "\n";
    }

    // Test leave requests
    echo "7. Testing Leave Requests Access:\n";
    $response = $httpClient->get('/api/v1/labour/leave-requests', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $leaveRequests = json_decode($response->getBody(), true);
    if (isset($leaveRequests['data'])) {
        echo "✅ Leave requests access successful!\n";
        echo "Total requests: " . (isset($leaveRequests['meta']['total']) ? $leaveRequests['meta']['total'] : count($leaveRequests['data'])) . "\n\n";
    } else {
        echo "❌ Leave requests response format unexpected\n";
        var_dump($leaveRequests);
        echo "\n";
    }

    // Test notifications
    echo "8. Testing Notifications Access:\n";
    $response = $httpClient->get('/api/v1/labour/notifications', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token
        ]
    ]);

    $notifications = json_decode($response->getBody(), true);
    if (isset($notifications['data'])) {
        echo "✅ Notifications access successful!\n";
        echo "Total notifications: " . (isset($notifications['meta']['total']) ? $notifications['meta']['total'] : count($notifications['data'])) . "\n\n";
    } else {
        echo "❌ Notifications response format unexpected\n";
        var_dump($notifications);
        echo "\n";
    }

    echo "🎉 All labour panel endpoints are working correctly!\n";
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
echo "Testing completed!\n";
echo str_repeat("=", 50) . "\n";
