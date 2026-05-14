<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\EcrFile;
use App\Models\Company;

class EcrFileFactory extends Factory
{
    protected $model = EcrFile::class;

    public function definition(): array
    {
        $types = ['pf_ecr', 'esi_xml', 'esic_xls'];
        $status = ['generated', 'uploaded', 'failed'];

        return [
            'company_id' => Company::factory(),
            'file_name' => $this->faker->word() . '.xml',
            'file_path' => '/storage/ecr/' . $this->faker->word() . '.xml',
            'file_type' => $this->faker->randomElement($types),
            'status' => $this->faker->randomElement($status),
            'meta' => ['note' => $this->faker->sentence()],
        ];
    }
}
