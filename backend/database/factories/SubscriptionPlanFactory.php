<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Str;

class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function definition(): array
    {
        $name = $this->faker->word() . ' Plan';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'price' => $this->faker->numberBetween(1000, 5000),
            'billing_cycle' => $this->faker->randomElement(['monthly', 'yearly']),
            'max_labours' => $this->faker->numberBetween(10, 100),
            'max_companies' => $this->faker->numberBetween(1, 5),
            'features' => json_encode(['gst_filing', 'pf_esi_filing', 'payroll', 'attendance', 'labour_management']),
            'is_active' => true,
        ];
    }
}
