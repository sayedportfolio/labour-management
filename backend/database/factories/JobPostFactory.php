<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\JobPost;
use App\Models\Company;

class JobPostFactory extends Factory
{
    protected $model = JobPost::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'title' => $this->faker->jobTitle(),
            'description' => $this->faker->paragraph(),
            'requirements' => $this->faker->paragraph(),
            'job_type' => $this->faker->randomElement(['full_time', 'part_time', 'contract']),
            'work_location' => $this->faker->city(),
            'salary_min' => $this->faker->numberBetween(20000, 50000),
            'salary_max' => $this->faker->numberBetween(50000, 100000),
            'salary_currency' => 'INR',
            'required_skills' => json_encode([$this->faker->word(), $this->faker->word()]),
            'vacancies' => $this->faker->numberBetween(1, 10),
            'application_deadline' => $this->faker->dateTimeBetween('now', '+30 days'),
            'status' => $this->faker->randomElement(['draft', 'published', 'closed']),
            'benefits' => $this->faker->paragraph(),
            'contact_email' => $this->faker->email(),
            'contact_phone' => $this->faker->phoneNumber(),
            'is_active' => true,
            'published_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
