<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Assigning Super Admin Role:\n";
echo "==========================\n";

$user = App\Models\User::where('email', 'admin@labourmanagement.com')->first();
$role = App\Models\Role::where('name', 'super_admin')->first();

if ($user && $role) {
    // Check if already has the role
    if ($user->roles()->where('role_id', $role->id)->exists()) {
        echo "User already has the super_admin role.\n";
    } else {
        $user->roles()->attach($role->id);
        echo "✅ Successfully assigned super_admin role to {$user->name}\n";
    }

    // Verify the assignment
    $user->refresh();
    echo "Current roles: " . implode(', ', $user->roles->pluck('name')->toArray()) . "\n";
    echo "Has super_admin: " . ($user->hasRole('super_admin') ? 'YES' : 'NO') . "\n";
} else {
    echo "❌ User or role not found!\n";
    if (!$user) echo "User not found\n";
    if (!$role) echo "Role not found\n";
}
