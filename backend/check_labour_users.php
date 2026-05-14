<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Labour Users:\n";
echo "============\n";

$users = App\Models\User::whereHas('roles', function ($q) {
    $q->where('name', 'labour');
})->get(['id', 'email', 'name']);

foreach ($users as $user) {
    echo "{$user->id}: {$user->email} - {$user->name}\n";

    // Check if user has labour relationship
    $labour = App\Models\Labour::where('user_id', $user->id)->first();
    if ($labour) {
        echo "  -> Labour ID: {$labour->id}, Employee ID: {$labour->employee_id}\n";
    } else {
        echo "  -> No labour record found\n";
    }
}

echo "\nAll Users:\n";
echo "==========\n";

$allUsers = App\Models\User::all(['id', 'email', 'name']);
foreach ($allUsers as $user) {
    echo "{$user->id}: {$user->email} - {$user->name}\n";

    // Show roles
    $roles = $user->roles->pluck('name')->toArray();
    echo "  -> Roles: " . implode(', ', $roles) . "\n";
}

echo "\nTesting Passwords:\n";
echo "=================\n";

// Test known passwords
$testUsers = [
    ['email' => 'admin@labourmanagement.com', 'password' => 'admin123'],
    ['email' => 'company@demo.com', 'password' => 'company123'],
    ['email' => 'priya.patel@demo.com', 'password' => 'labour123']
];

foreach ($testUsers as $test) {
    $user = App\Models\User::where('email', $test['email'])->first();
    if ($user) {
        $valid = \Illuminate\Support\Facades\Hash::check($test['password'], $user->password);
        echo "Email: {$test['email']}, Password: {$test['password']} -> " . ($valid ? 'VALID' : 'INVALID') . "\n";
    }
}
