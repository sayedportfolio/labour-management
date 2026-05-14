<?php

namespace App\Observers;

use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RoleObserver
{
    public function created(Role $role): void
    {
        $this->logActivity('created', $role, 'Role created: ' . $role->name);
    }

    public function updated(Role $role): void
    {
        $this->logActivity('updated', $role, 'Role updated: ' . $role->name);
    }

    public function deleted(Role $role): void
    {
        $this->logActivity('deleted', $role, 'Role deleted: ' . $role->name);
    }

    private function logActivity(string $event, Role $role, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => Role::class,
            'model_id' => $role->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'roles',
            'description' => $description,
            'old_values' => json_encode($role->getOriginal()),
            'new_values' => json_encode($role->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
