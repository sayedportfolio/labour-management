<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Super Admin User Check:\n";
echo "======================\n";

$user = App\Models\User::where('email', 'admin@labourmanagement.com')->first();

if ($user) {
    echo "User: {$user->name} ({$user->email})\n";
    echo "Roles: ";

    $roles = $user->roles->pluck('name')->toArray();
    echo implode(', ', $roles) . "\n";

    // Check if has super_admin role
    $hasSuperAdmin = $user->hasRole('super_admin');
    echo "Has super_admin role: " . ($hasSuperAdmin ? 'YES' : 'NO') . "\n";

    // Check if has any admin role
    $hasAdmin = $user->hasRole('admin');
    echo "Has admin role: " . ($hasAdmin ? 'YES' : 'NO') . "\n";

    // Check all roles
    echo "All roles details:\n";
    foreach ($user->roles as $role) {
        echo "  - {$role->name}: {$role->display_name}\n";
    }
} else {
    echo "User not found!\n";
}

echo "\nAll Roles in System:\n";
echo "===================\n";

$allRoles = App\Models\Role::all();
foreach ($allRoles as $role) {
    echo "{$role->id}: {$role->name} - {$role->display_name}\n";
}
