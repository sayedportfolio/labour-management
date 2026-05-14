<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\CompanySupervisor;
use App\Models\Company;
use App\Models\User;

class CompanySupervisorFactory extends Factory
{
    protected $model = CompanySupervisor::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory()->create(['role' => 'supervisor'])->id,
            'can_manage_jobs' => $this->faker->boolean(90),
            'can_manage_labours' => $this->faker->boolean(90),
            'can_mark_attendance' => $this->faker->boolean(90),
            'can_generate_salary' => $this->faker->boolean(90),
            'can_view_reports' => $this->faker->boolean(90),
            'can_manage_finance' => $this->faker->boolean(50),
        ];
    }
}
