<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\CompanyDocument;
use App\Models\Company;

class CompanyDocumentFactory extends Factory
{
    protected $model = CompanyDocument::class;

    public function definition(): array
    {
        $types = [
            'gst_certificate',
            'pan_certificate',
            'incorporation_certificate',
            'trade_license',
            'partnership_deed',
            'moa_aoa',
            'utility_bill',
            'rent_agreement',
            'bank_cancelled_cheque',
            'bank_statement',
            'authorized_aadhaar',
            'authorized_pan',
            'authorized_photo',
            'esi_employer_code',
            'pf_establishment_code',
            'specimen_signature',
            'other'
        ];

        return [
            'company_id' => Company::factory(),
            'document_type' => $this->faker->randomElement($types),
            'file_path' => '/storage/company_docs/' . $this->faker->word() . '.pdf',
            'file_name' => $this->faker->word() . '.pdf',
            'document_number' => strtoupper($this->faker->bothify('??######')),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+5 years')->format('Y-m-d'),
            'status' => $this->faker->randomElement(['active', 'expired', 'rejected']),
            'uploaded_by' => 1, // Assume user exists
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
