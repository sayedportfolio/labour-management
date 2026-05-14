<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use App\Models\Labour;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        // Get a random existing labour or create one
        $labour = Labour::inRandomOrder()->first() ?? Labour::factory()->create();
        return [
            'company_id' => $labour->current_employer_id ?? 1,
            'labour_id' => $labour->id,
            'leave_type' => $this->faker->randomElement(['sick_leave', 'casual_leave', 'annual_leave', 'maternity_leave']),
            'start_date' => $this->faker->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'end_date' => $this->faker->dateTimeBetween('+31 days', '+60 days')->format('Y-m-d'),
            'total_days' => $this->faker->numberBetween(1, 10),
            'reason' => $this->faker->sentence(),
            'contact_number' => $this->faker->phoneNumber(),
            'emergency_contact' => $this->faker->name() . ' - ' . $this->faker->phoneNumber(),
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected']),
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'approved',
            'approved_by' => 1,
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'rejected',
            'approved_by' => 1,
            'approved_at' => now(),
            'rejection_reason' => $this->faker->sentence(),
        ]);
    }
}
