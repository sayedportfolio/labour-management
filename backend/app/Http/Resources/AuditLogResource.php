<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id ?? null,
            'model_type' => $this->model_type,
            'model_id' => $this->model_id,
            'event' => $this->event,
            'user_id' => $this->user_id,
            'user_type' => $this->user_type,
            'action' => $this->action,
            'module' => $this->module,
            'description' => $this->description,
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'metadata' => $this->metadata,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at,

            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),

            // Computed fields
            'model_name' => $this->getModelName(),
            'action_label' => $this->getActionLabel(),
            'module_label' => $this->getModuleLabel(),
            'created_at_display' => $this->created_at?->format('M j, Y H:i:s'),
            'time_ago' => $this->created_at?->diffForHumans(),
            'has_changes' => $this->hasChanges(),
            'changes_summary' => $this->getChangesSummary(),
        ];
    }

    private function getModelName(): string
    {
        if (!$this->model_type) return 'Unknown';

        return match ($this->model_type) {
            'App\Models\User' => 'User',
            'App\Models\Company' => 'Company',
            'App\Models\Labour' => 'Labour',
            'App\Models\Attendance' => 'Attendance',
            'App\Models\SalaryRecord' => 'Salary Record',
            'App\Models\Payment' => 'Payment',
            default => class_basename($this->model_type)
        };
    }

    private function getActionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
            'login' => 'Logged In',
            'logout' => 'Logged Out',
            default => ucfirst($this->action)
        };
    }

    private function getModuleLabel(): string
    {
        return match ($this->module) {
            'users' => 'User Management',
            'companies' => 'Company Management',
            'labours' => 'Labour Management',
            'attendances' => 'Attendance Tracking',
            'salary_records' => 'Payroll Management',
            'payments' => 'Payment Processing',
            'gst_filings' => 'GST Compliance',
            'pf_esi_filings' => 'PF/ESI Compliance',
            default => ucfirst(str_replace('_', ' ', $this->module))
        };
    }

    private function hasChanges(): bool
    {
        return !empty($this->old_values) || !empty($this->new_values);
    }

    private function getChangesSummary(): ?string
    {
        if (!$this->hasChanges()) return null;

        $oldCount = is_array($this->old_values) ? count($this->old_values) : 0;
        $newCount = is_array($this->new_values) ? count($this->new_values) : 0;

        return "Changed {$oldCount} → {$newCount} fields";
    }
}
