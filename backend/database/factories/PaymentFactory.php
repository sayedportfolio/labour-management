<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Payment;
use App\Models\Company;
use App\Models\User;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $types = ['labour_registration', 'subscription', 'salary_disbursement', 'pf_challan', 'esi_challan', 'gst_payment'];

        return [
            'company_id' => Company::factory(),
            'user_id' => User::factory(),
            'type' => $this->faker->randomElement($types),
            'gateway' => 'razorpay',
            'gateway_txn_id' => $this->faker->uuid(),
            'amount' => $this->faker->numberBetween(1000, 50000),
            'status' => $this->faker->randomElement(['pending', 'success', 'failed']),
            'meta' => ['note' => $this->faker->sentence()],
            'reference_no' => $this->faker->bothify('REF-#######'),
        ];
    }
}
