<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$company = \App\Models\Company::first();
if ($company) {
    $data = [
        'company_id' => $company->id,
        'gateway_name' => 'test_gateway',
        'gateway_type' => 'test_type',
        'credentials' => ['key' => 'value'],
        'config' => ['setting' => 'value'],
        'is_active' => true,
        'is_test_mode' => true
    ];
    try {
        $credential = \App\Models\PaymentCredential::create($data);
        echo 'Success: Credential created with ID ' . $credential->id . PHP_EOL;
        print_r($credential->toArray());
    } catch (Exception $e) {
        echo 'Error: ' . $e->getMessage() . PHP_EOL;
    }
} else {
    echo 'No company found' . PHP_EOL;
}
