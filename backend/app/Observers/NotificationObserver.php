<?php

namespace App\Observers;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class NotificationObserver
{
    public function created(Notification $notification): void
    {
        $this->logActivity('created', $notification, 'Notification created: ' . $notification->subject);
    }

    public function updated(Notification $notification): void
    {
        if ($notification->wasChanged('status')) {
            $status = $notification->status;
            $this->logActivity('updated', $notification, "Notification status changed to: {$status}");
        } elseif ($notification->wasChanged('sent_at')) {
            $this->logActivity('updated', $notification, 'Notification sent');
        } elseif ($notification->wasChanged('delivered_at')) {
            $this->logActivity('updated', $notification, 'Notification delivered');
        } else {
            $this->logActivity('updated', $notification, 'Notification updated');
        }
    }

    public function deleted(Notification $notification): void
    {
        $this->logActivity('deleted', $notification, 'Notification deleted: ' . $notification->subject);
    }

    private function logActivity(string $event, Notification $notification, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => Notification::class,
            'model_id' => $notification->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'notifications',
            'description' => $description,
            'old_values' => json_encode($notification->getOriginal()),
            'new_values' => json_encode($notification->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
