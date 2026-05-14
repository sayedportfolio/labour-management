<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\LabourDocument;
use App\Models\Labour;
use App\Models\Company;

class LabourDocumentFactory extends Factory
{
    protected $model = LabourDocument::class;

    public function definition(): array
    {
        $types = ['aadhaar_front', 'aadhaar_back', 'pan', 'esic_card', 'uan_card', 'bank_passbook', 'photo', 'signature', 'other'];

        return [
            'labour_id' => Labour::factory(),
            'company_id' => Company::factory(),
            'document_type' => $this->faker->randomElement($types),
            'file_path' => '/storage/labour_docs/' . $this->faker->word() . '.pdf',
            'file_name' => $this->faker->word() . '.pdf',
            'document_number' => strtoupper($this->faker->bothify('??######')),
            'expiry_date' => $this->faker->dateTimeBetween('now', '+5 years')->format('Y-m-d'),
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected', 'expired']),
            'is_verified' => $this->faker->boolean(70),
            'uploaded_by' => 1, // Assume user exists
            'verified_by' => null,
            'verified_at' => null,
        ];
    }
}
