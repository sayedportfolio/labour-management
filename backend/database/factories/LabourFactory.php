<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Labour;
use App\Models\User;
use App\Models\Company;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Labour>
 */
class LabourFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Labour::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->create()->id,
            'current_employer_id' => Company::factory()->create()->id,
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'email' => $this->faker->unique()->safeEmail,
            'phone' => $this->faker->phoneNumber,
            'date_of_birth' => $this->faker->dateTimeBetween('-50 years', '-18 years'),
            'aadhaar_number' => $this->faker->unique()->numerify('############'),
            'pan_number' => $this->faker->unique()->regexify('[A-Z]{5}[0-9]{4}[A-Z]{1}'),
            'address' => $this->faker->address,
            'city' => $this->faker->city,
            'state' => $this->faker->state,
            'pincode' => $this->faker->postcode,
            'emergency_contact_name' => $this->faker->name,
            'emergency_contact_phone' => $this->faker->phoneNumber,
            'bank_account_number' => $this->faker->bankAccountNumber,
            'bank_ifsc_code' => $this->faker->regexify('[A-Z]{4}0[A-Z0-9]{6}'),
            'bank_name' => $this->faker->randomElement([
                'State Bank of India',
                'HDFC Bank',
                'ICICI Bank',
                'Axis Bank',
                'Punjab National Bank'
            ]),
            'daily_wage_rate' => $this->faker->numberBetween(300, 1000),
            'is_verified' => $this->faker->boolean(80),
            'is_active' => $this->faker->boolean(95),
        ];
    }

    /**
     * Indicate that the labour is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn(array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create labour without employer.
     */
    public function unemployed(): static
    {
        return $this->state(fn(array $attributes) => [
            'current_employer_id' => null,
        ]);
    }
}
