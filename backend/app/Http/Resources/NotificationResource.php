<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'event' => $this->event,
            'recipient_id' => $this->recipient_id,
            'sender_id' => $this->sender_id,
            'subject' => $this->subject,
            'message' => $this->message,
            'data' => $this->data,
            'status' => $this->status,
            'sent_at' => $this->sent_at,
            'delivered_at' => $this->delivered_at,
            'error_message' => $this->error_message,
            'retry_count' => $this->retry_count,
            'next_retry_at' => $this->next_retry_at,
            'priority' => $this->priority,
            'channel' => $this->channel,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'recipient' => new UserResource($this->whenLoaded('recipient')),
            'sender' => new UserResource($this->whenLoaded('sender')),

            // Computed fields
            'type_label' => $this->getTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'priority_label' => $this->getPriorityLabel(),
            'channel_label' => $this->getChannelLabel(),
            'is_sent' => $this->isSent(),
            'is_delivered' => $this->isDelivered(),
            'is_failed' => $this->isFailed(),
            'can_retry' => $this->canRetry(),
            'sent_at_display' => $this->sent_at?->format('M j, Y H:i'),
            'delivered_at_display' => $this->delivered_at?->format('M j, Y H:i'),
            'time_ago' => $this->created_at?->diffForHumans(),
        ];
    }

    private function getTypeLabel(): string
    {
        return match ($this->type) {
            'system' => 'System Notification',
            'payment' => 'Payment Notification',
            'compliance' => 'Compliance Alert',
            'attendance' => 'Attendance Alert',
            'leave' => 'Leave Request',
            'salary' => 'Salary Notification',
            'subscription' => 'Subscription Update',
            default => ucfirst($this->type)
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'sent' => 'Sent',
            'delivered' => 'Delivered',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status)
        };
    }

    private function getPriorityLabel(): string
    {
        return match ($this->priority) {
            'low' => 'Low Priority',
            'normal' => 'Normal Priority',
            'high' => 'High Priority',
            'urgent' => 'Urgent',
            default => ucfirst($this->priority ?? 'normal')
        };
    }

    private function getChannelLabel(): string
    {
        return match ($this->channel) {
            'email' => 'Email',
            'sms' => 'SMS',
            'push' => 'Push Notification',
            'in_app' => 'In-App Notification',
            default => ucfirst(str_replace('_', ' ', $this->channel ?? 'email'))
        };
    }

    private function canRetry(): bool
    {
        return $this->status === 'failed' && $this->retry_count < 3;
    }
}
