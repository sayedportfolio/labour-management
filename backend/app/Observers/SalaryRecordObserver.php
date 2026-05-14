<?php

namespace App\Observers;

use App\Models\SalaryRecord;

class SalaryRecordObserver
{
    /**
     * Handle the SalaryRecord "created" event.
     */
    public function created(SalaryRecord $salaryRecord): void
    {
        //
    }

    /**
     * Handle the SalaryRecord "updated" event.
     */
    public function updated(SalaryRecord $salaryRecord): void
    {
        //
    }

    /**
     * Handle the SalaryRecord "deleted" event.
     */
    public function deleted(SalaryRecord $salaryRecord): void
    {
        //
    }

    /**
     * Handle the SalaryRecord "restored" event.
     */
    public function restored(SalaryRecord $salaryRecord): void
    {
        //
    }

    /**
     * Handle the SalaryRecord "force deleted" event.
     */
    public function forceDeleted(SalaryRecord $salaryRecord): void
    {
        //
    }
}
