<?php

namespace App\Services;

use App\Models\SalaryRecord;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SalarySlipService
{
    /**
     * Generate PDF salary slip for a salary record
     */
    public function generateSalarySlip(SalaryRecord $salaryRecord): string
    {
        try {
            // Load relationships if not already loaded
            if (!$salaryRecord->relationLoaded('company')) {
                $salaryRecord->load('company');
            }
            if (!$salaryRecord->relationLoaded('labour')) {
                $salaryRecord->load('labour');
            }

            $company = $salaryRecord->company;
            $labour = $salaryRecord->labour;

            // Check if relationships exist
            if (!$company) {
                throw new \Exception('Company relationship not found for salary record');
            }
            if (!$labour) {
                throw new \Exception('Labour relationship not found for salary record');
            }

            $data = [
                'company' => $company,
                'labour' => $labour,
                'salary' => $salaryRecord,
                'month_year' => \Carbon\Carbon::parse($salaryRecord->salary_month)->format('F Y'),
            ];

            Log::info('Generating salary slip with data', [
                'salary_record_id' => $salaryRecord->id,
                'company_id' => $company->id,
                'labour_id' => $labour->id,
                'has_allowances' => !empty($salaryRecord->allowances),
                'has_deductions' => !empty($salaryRecord->deductions)
            ]);

            $pdf = Pdf::loadView('pdf.salary-slip', $data);

            // Generate filename
            $employeeId = $labour->employee_id ?? 'EMP_' . $labour->id;
            $filename = 'salary_slip_' . $employeeId . '_' . $salaryRecord->salary_month->format('Y_m') . '.pdf';

            // Save to storage
            $path = 'salary-slips/' . $filename;
            $pdfContent = $pdf->output();

            if (Storage::put($path, $pdfContent)) {
                Log::info('Salary slip generated and saved', [
                    'salary_record_id' => $salaryRecord->id,
                    'labour_id' => $labour->id,
                    'filename' => $filename,
                    'path' => $path,
                    'file_size' => strlen($pdfContent)
                ]);

                return $path;
            } else {
                throw new \Exception('Failed to save PDF file to storage');
            }
        } catch (\Exception $e) {
            Log::error('Failed to generate salary slip', [
                'salary_record_id' => $salaryRecord->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Generate bulk salary slips for multiple salary records
     */
    public function generateBulkSalarySlips(array $salaryRecords): array
    {
        $results = [];

        foreach ($salaryRecords as $salaryRecord) {
            try {
                $path = $this->generateSalarySlip($salaryRecord);
                $results[] = [
                    'salary_record_id' => $salaryRecord->id,
                    'labour_id' => $salaryRecord->labour_id,
                    'filename' => basename($path),
                    'path' => $path,
                    'status' => 'success'
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'salary_record_id' => $salaryRecord->id,
                    'labour_id' => $salaryRecord->labour_id,
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get salary slip download URL
     */
    public function getSalarySlipUrl(string $path): string
    {
        return Storage::url($path);
    }

    /**
     * Generate master salary slip PDF for all labours in a company for a specific month
     */
    public function generateMasterSalarySlip(int $companyId, string $yearMonth): string
    {
        try {
            $company = Company::findOrFail($companyId);

            // Get salary records for the company and month with labour relationships
            $salaryRecords = SalaryRecord::with('labour')
                ->where('company_id', $companyId)
                ->where('salary_month', $yearMonth . '-01')
                ->orderBy('labour.employee_id')
                ->get();

            // Calculate totals
            $totals = [
                'basic_salary' => $salaryRecords->sum('basic_salary'),
                'overtime_amount' => $salaryRecords->sum('overtime_amount'),
                'gross_salary' => $salaryRecords->sum('gross_salary'),
                'pf_contribution' => $salaryRecords->sum('pf_employee_contribution'),
                'esi_contribution' => $salaryRecords->sum('esi_employee_contribution'),
                'total_deductions' => $salaryRecords->sum('total_deductions'),
                'net_salary' => $salaryRecords->sum('net_salary'),
            ];

            $data = [
                'company' => $company,
                'salaryRecords' => $salaryRecords,
                'totals' => $totals,
                'month_year' => \Carbon\Carbon::parse($yearMonth . '-01')->format('F Y'),
            ];

            $pdf = Pdf::loadView('pdf.master-salary-slip', $data);

            // Generate filename
            $filename = 'master_salary_slip_' . $company->name . '_' . $yearMonth . '.pdf';

            // Clean filename (remove special characters)
            $filename = preg_replace('/[^A-Za-z0-9\-_.]/', '_', $filename);

            // Save to storage
            $path = 'master-salary-slips/' . $filename;
            Storage::put($path, $pdf->output());

            Log::info('Master salary slip generated', [
                'company_id' => $companyId,
                'year_month' => $yearMonth,
                'total_records' => $salaryRecords->count(),
                'filename' => $filename
            ]);

            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to generate master salary slip', [
                'company_id' => $companyId,
                'year_month' => $yearMonth,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Delete salary slip file
     */
    public function deleteSalarySlip(string $path): bool
    {
        return Storage::delete($path);
    }
}
