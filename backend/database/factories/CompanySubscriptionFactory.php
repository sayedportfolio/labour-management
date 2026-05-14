<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\CompanySubscription;
use App\Models\Company;
use App\Models\SubscriptionPlan;

class CompanySubscriptionFactory extends Factory
{
    protected $model = CompanySubscription::class;

    public function definition(): array
    {
        $plan = SubscriptionPlan::factory()->create();

        $starts = $this->faker->dateTimeBetween('-1 month', 'now');
        $ends = (clone $starts)->modify('+1 month');

        return [
            'company_id' => Company::factory(),
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => $starts->format('Y-m-d'),
            'current_period_end' => $ends->format('Y-m-d'),
            'ends_at' => $ends->format('Y-m-d'),
        ];
    }
}
