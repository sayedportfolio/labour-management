<?php

namespace App\Observers;

use App\Models\Company;
use Illuminate\Support\Facades\DB;

class CompanyObserver
{
    public function created(Company $company): void
    {
        $this->logActivity('created', $company, 'Company profile created');
    }

    public function updated(Company $company): void
    {
        if ($company->wasChanged('is_active')) {
            $action = $company->is_active ? 'activated' : 'deactivated';
            $this->logActivity('updated', $company, "Company {$action}");
        } else {
            $this->logActivity('updated', $company, 'Company profile updated');
        }
    }

    public function deleted(Company $company): void
    {
        $this->logActivity('deleted', $company, 'Company profile deleted');
    }

    private function logActivity(string $event, Company $company, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => Company::class,
            'model_id' => $company->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'companies',
            'description' => $description,
            'old_values' => json_encode($company->getOriginal()),
            'new_values' => json_encode($company->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
