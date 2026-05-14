<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\Labour;

class JobApplicationFactory extends Factory
{
    protected $model = JobApplication::class;

    public function definition(): array
    {
        return [
            'job_post_id' => JobPost::factory(),
            'labour_id' => Labour::factory(),
            'cover_letter' => $this->faker->paragraph(),
            'additional_info' => json_encode([
                'expected_salary' => $this->faker->numberBetween(20000, 50000),
                'availability' => $this->faker->dateTimeBetween('now', '+1 month')->format('Y-m-d')
            ]),
            'status' => $this->faker->randomElement(['pending', 'shortlisted', 'interview_scheduled', 'approved', 'offer_extended', 'rejected', 'withdrawn']),
            'notes' => $this->faker->sentence(),
            'applied_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
