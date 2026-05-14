<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Labour;

class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        $checkIn = $this->faker->dateTimeThisMonth();
        $checkOut = (clone $checkIn)->modify('+8 hours');

        return [
            'company_id' => Company::factory(),
            'labour_id' => Labour::factory(),
            'attendance_date' => $checkIn->format('Y-m-d'),
            'check_in_time' => $checkIn->format('H:i:s'),
            'check_out_time' => $checkOut->format('H:i:s'),
            'working_hours' => 8.0,
            'status' => 'present',
            'notes' => $this->faker->sentence(),
        ];
    }
}
