<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'value' => $this->value,
            'parsed_value' => $this->getParsedValue(),
            'type' => $this->type,
            'group' => $this->group,
            'description' => $this->description,
            'is_public' => $this->is_public,
            'is_editable' => $this->is_editable,
            'company_id' => $this->company_id,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'createdBy' => new UserResource($this->whenLoaded('createdBy')),
            'updatedBy' => new UserResource($this->whenLoaded('updatedBy')),

            // Computed fields
            'type_label' => $this->getTypeLabel(),
            'group_label' => $this->getGroupLabel(),
            'is_global' => $this->company_id === null,
            'is_company_specific' => $this->company_id !== null,
            'formatted_value' => $this->getFormattedValue(),
            'can_be_modified' => $this->is_editable,
            'visibility' => $this->is_public ? 'Public' : 'Private',
        ];
    }

    private function getTypeLabel(): string
    {
        return match ($this->type) {
            'string' => 'Text',
            'integer' => 'Number',
            'decimal', 'float' => 'Decimal',
            'boolean' => 'Yes/No',
            'json' => 'JSON Data',
            'array' => 'List',
            default => ucfirst($this->type)
        };
    }

    private function getGroupLabel(): string
    {
        return match ($this->group) {
            'system' => 'System Settings',
            'payroll' => 'Payroll Settings',
            'compliance' => 'Compliance Settings',
            'notification' => 'Notification Settings',
            'security' => 'Security Settings',
            'appearance' => 'Appearance Settings',
            default => ucfirst(str_replace('_', ' ', $this->group ?? 'general'))
        };
    }

    private function getFormattedValue(): string
    {
        $parsed = $this->getParsedValue();

        return match ($this->type) {
            'boolean' => $parsed ? 'Yes' : 'No',
            'json', 'array' => json_encode($parsed, JSON_PRETTY_PRINT),
            default => (string) $parsed
        };
    }
}
