<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\GstInvoice;
use App\Models\Company;

class GstInvoiceFactory extends Factory
{
    protected $model = GstInvoice::class;

    public function definition(): array
    {
        $items = [
            ['name' => 'Labour Work', 'quantity' => 1, 'rate' => 10000, 'tax' => 1800],
            ['name' => 'Overtime', 'quantity' => 1, 'rate' => 2000, 'tax' => 360],
        ];

        $taxable = collect($items)->sum(fn($i) => $i['rate']);
        $totalTax = collect($items)->sum(fn($i) => $i['tax']);
        $invoiceTotal = $taxable + $totalTax;

        return [
            'company_id' => Company::factory(),
            'invoice_no' => strtoupper($this->faker->bothify('INV-####')),
            'invoice_date' => now(),
            'type' => 'sale',
            'taxable_value' => $taxable,
            'total_tax' => $totalTax,
            'invoice_total' => $invoiceTotal,
            'buyer_gstin' => strtoupper($this->faker->bothify('22#########2Z5')),
            'seller_gstin' => strtoupper($this->faker->bothify('22#########2Z5')),
            'items' => $items,
            'raw' => ['raw_data' => $this->faker->text()],
        ];
    }
}
