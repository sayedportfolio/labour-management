<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserObserver
{
    public function created(User $user): void
    {
        $this->logActivity('created', $user, 'User account created');
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged('is_active')) {
            $action = $user->is_active ? 'activated' : 'deactivated';
            $this->logActivity('updated', $user, "User account {$action}");
        } elseif ($user->wasChanged('email_verified_at')) {
            $this->logActivity('updated', $user, 'Email verified');
        } else {
            $this->logActivity('updated', $user, 'User profile updated');
        }
    }

    public function deleted(User $user): void
    {
        $this->logActivity('deleted', $user, 'User account deleted');
    }

    public function restored(User $user): void
    {
        $this->logActivity('restored', $user, 'User account restored');
    }

    private function logActivity(string $event, User $user, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => User::class,
            'model_id' => $user->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'users',
            'description' => $description,
            'old_values' => json_encode($user->getOriginal()),
            'new_values' => json_encode($user->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
