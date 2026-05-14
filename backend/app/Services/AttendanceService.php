<?php

namespace App\Services;

use App\Services\Contracts\AttendanceServiceInterface;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AttendanceService implements AttendanceServiceInterface
{
    protected $AttendanceRepository;

    public function __construct(AttendanceRepositoryInterface $AttendanceRepository)
    {
        $this->AttendanceRepository = $AttendanceRepository;
    }

    public function getAll(): Collection
    {
        return $this->AttendanceRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->AttendanceRepository->getPaginated($perPage, $conditions);
    }

    public function findById($id)
    {
        return $this->AttendanceRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->AttendanceRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->AttendanceRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->AttendanceRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->AttendanceRepository->findWhere($conditions);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->AttendanceRepository->findOneWhere($conditions);
    }

    public function byCompany(int $companyId)
    {
        return $this->AttendanceRepository->byCompany($companyId);
    }

    public function byLabour(int $labourId)
    {
        return $this->AttendanceRepository->byLabour($labourId);
    }

    public function byDate(string $date)
    {
        return $this->AttendanceRepository->byDate($date);
    }

    public function byDateRange(string $startDate, string $endDate)
    {
        return $this->AttendanceRepository->byDateRange($startDate, $endDate);
    }

    public function present()
    {
        return $this->AttendanceRepository->present();
    }

    public function absent()
    {
        return $this->AttendanceRepository->absent();
    }

    public function withOvertime()
    {
        return $this->AttendanceRepository->withOvertime();
    }

    public function whereHas(string $relation, callable $callback)
    {
        return $this->AttendanceRepository->whereHas($relation, $callback);
    }

    public function with(array $relations)
    {
        return $this->AttendanceRepository->with($relations);
    }

    /**
     * Bulk mark attendance for multiple labours on a specific date
     */
    public function bulkMarkAttendance(int $companyId, string $attendanceDate, array $attendanceData): array
    {
        $results = [
            'total_processed' => 0,
            'success_count' => 0,
            'error_count' => 0,
            'results' => []
        ];

        foreach ($attendanceData as $attendance) {
            try {
                $results['total_processed']++;

                // Prepare attendance data
                $data = [
                    'company_id' => $companyId,
                    'labour_id' => $attendance['labour_id'],
                    'attendance_date' => $attendanceDate,
                    'status' => $attendance['status'] ?? 'present',
                    'check_in_time' => isset($attendance['check_in_time']) ? $attendance['check_in_time'] : null,
                    'check_out_time' => isset($attendance['check_out_time']) ? $attendance['check_out_time'] : null,
                    'working_hours' => $attendance['working_hours'] ?? 0,
                    'overtime_hours' => $attendance['overtime_hours'] ?? 0,
                    'notes' => $attendance['notes'] ?? null,
                    'marked_by' => auth()->id(),
                    'marked_by_type' => 'company'
                ];

                // Check if attendance already exists for this labour and date
                $existingAttendance = $this->AttendanceRepository->findWhere([
                    'company_id' => $companyId,
                    'labour_id' => $attendance['labour_id'],
                    'attendance_date' => $attendanceDate
                ])->first();

                if ($existingAttendance) {
                    // Update existing attendance
                    $updatedAttendance = $this->AttendanceRepository->update($existingAttendance->id, $data);
                    $results['results'][] = [
                        'labour_id' => $attendance['labour_id'],
                        'action' => 'updated',
                        'attendance_id' => $updatedAttendance->id,
                        'status' => 'success'
                    ];
                } else {
                    // Create new attendance
                    $newAttendance = $this->AttendanceRepository->create($data);
                    $results['results'][] = [
                        'labour_id' => $attendance['labour_id'],
                        'action' => 'created',
                        'attendance_id' => $newAttendance->id,
                        'status' => 'success'
                    ];
                }

                $results['success_count']++;
            } catch (\Exception $e) {
                $results['error_count']++;
                $results['results'][] = [
                    'labour_id' => $attendance['labour_id'],
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get attendance summary for a company on a specific date
     */
    public function getAttendanceSummary(int $companyId, string $date): array
    {
        $attendances = $this->AttendanceRepository->findWhere([
            'company_id' => $companyId,
            'attendance_date' => $date
        ]);

        $summary = [
            'date' => $date,
            'total_labours' => 0, // This would need to be calculated from labours table
            'present_count' => 0,
            'absent_count' => 0,
            'half_day_count' => 0,
            'total_working_hours' => 0,
            'total_overtime_hours' => 0,
            'marked_attendance' => $attendances->count()
        ];

        foreach ($attendances as $attendance) {
            if ($attendance->status === 'present') {
                $summary['present_count']++;
            } elseif ($attendance->status === 'absent') {
                $summary['absent_count']++;
            } elseif ($attendance->status === 'half_day') {
                $summary['half_day_count']++;
            }

            $summary['total_working_hours'] += $attendance->working_hours;
            $summary['total_overtime_hours'] += $attendance->overtime_hours;
        }

        return $summary;
    }

    /**
     * Mark attendance for a single labour
     */
    public function markIndividualAttendance(int $companyId, int $labourId, string $attendanceDate, array $attendanceData): mixed
    {
        $data = array_merge($attendanceData, [
            'company_id' => $companyId,
            'labour_id' => $labourId,
            'attendance_date' => $attendanceDate,
            'marked_by' => auth()->id(),
            'marked_by_type' => 'company'
        ]);

        // Check if attendance already exists
        $existingAttendance = $this->AttendanceRepository->findWhere([
            'company_id' => $companyId,
            'labour_id' => $labourId,
            'attendance_date' => $attendanceDate
        ])->first();

        if ($existingAttendance) {
            return $this->AttendanceRepository->update($existingAttendance->id, $data);
        } else {
            return $this->AttendanceRepository->create($data);
        }
    }

    /**
     * Bulk mark attendance for multiple labours for an entire month
     */
    public function bulkMarkMonthlyAttendance(int $companyId, string $yearMonth, array $labourAttendanceData): array
    {
        // Parse year and month (YYYY-MM format)
        $dateParts = explode('-', $yearMonth);
        $year = (int)$dateParts[0];
        $month = (int)$dateParts[1];

        // Get all working days in the month (excluding Sundays)
        $workingDays = $this->getWorkingDaysInMonth($year, $month);

        $results = [
            'month' => $yearMonth,
            'total_working_days' => count($workingDays),
            'total_labours' => count($labourAttendanceData),
            'total_records_expected' => count($workingDays) * count($labourAttendanceData),
            'total_processed' => 0,
            'success_count' => 0,
            'error_count' => 0,
            'results' => []
        ];

        foreach ($labourAttendanceData as $labourData) {
            $labourId = $labourData['labour_id'];
            $defaultStatus = $labourData['status'] ?? 'present';
            $defaultWorkingHours = $labourData['working_hours'] ?? 8;
            $defaultOvertimeHours = $labourData['overtime_hours'] ?? 0;
            $defaultNotes = $labourData['notes'] ?? null;

            foreach ($workingDays as $date) {
                try {
                    $results['total_processed']++;

                    // Prepare attendance data
                    $data = [
                        'company_id' => $companyId,
                        'labour_id' => $labourId,
                        'attendance_date' => $date,
                        'status' => $defaultStatus,
                        'check_in_time' => $defaultStatus === 'present' ? '09:00:00' : null,
                        'check_out_time' => $defaultStatus === 'present' ? date('H:i:s', strtotime('09:00:00') + ($defaultWorkingHours * 3600)) : null,
                        'working_hours' => $defaultStatus === 'present' ? $defaultWorkingHours : 0,
                        'overtime_hours' => $defaultStatus === 'present' ? $defaultOvertimeHours : 0,
                        'notes' => $defaultNotes,
                        'marked_by' => auth()->id(),
                        'marked_by_type' => 'company'
                    ];

                    // Check if attendance already exists for this labour and date
                    $existingAttendance = $this->AttendanceRepository->findWhere([
                        'company_id' => $companyId,
                        'labour_id' => $labourId,
                        'attendance_date' => $date
                    ])->first();

                    if ($existingAttendance) {
                        // Update existing attendance
                        $updatedAttendance = $this->AttendanceRepository->update($existingAttendance->id, $data);
                        $results['results'][] = [
                            'labour_id' => $labourId,
                            'date' => $date,
                            'action' => 'updated',
                            'attendance_id' => $updatedAttendance->id,
                            'status' => 'success'
                        ];
                    } else {
                        // Create new attendance
                        $newAttendance = $this->AttendanceRepository->create($data);
                        $results['results'][] = [
                            'labour_id' => $labourId,
                            'date' => $date,
                            'action' => 'created',
                            'attendance_id' => $newAttendance->id,
                            'status' => 'success'
                        ];
                    }

                    $results['success_count']++;
                } catch (\Exception $e) {
                    $results['error_count']++;
                    $results['results'][] = [
                        'labour_id' => $labourId,
                        'date' => $date,
                        'status' => 'error',
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Mark monthly attendance for a single labour
     */
    public function markIndividualMonthlyAttendance(int $companyId, int $labourId, string $yearMonth, array $attendancePattern): array
    {
        // Parse year and month (YYYY-MM format)
        $dateParts = explode('-', $yearMonth);
        $year = (int)$dateParts[0];
        $month = (int)$dateParts[1];

        // Get all working days in the month (excluding Sundays)
        $workingDays = $this->getWorkingDaysInMonth($year, $month);

        $results = [
            'labour_id' => $labourId,
            'month' => $yearMonth,
            'total_working_days' => count($workingDays),
            'total_processed' => 0,
            'success_count' => 0,
            'error_count' => 0,
            'results' => []
        ];

        foreach ($workingDays as $date) {
            try {
                $results['total_processed']++;

                // Get attendance data for this specific date, fallback to default pattern
                $dateKey = date('d', strtotime($date)); // Day of month as key
                $dayData = $attendancePattern[$dateKey] ?? $attendancePattern['default'] ?? [
                    'status' => 'present',
                    'working_hours' => 8,
                    'overtime_hours' => 0,
                    'notes' => null
                ];

                // Prepare attendance data
                $data = [
                    'company_id' => $companyId,
                    'labour_id' => $labourId,
                    'attendance_date' => $date,
                    'status' => $dayData['status'] ?? 'present',
                    'check_in_time' => ($dayData['status'] ?? 'present') === 'present' ? '09:00:00' : null,
                    'check_out_time' => ($dayData['status'] ?? 'present') === 'present' ? date('H:i:s', strtotime('09:00:00') + (($dayData['working_hours'] ?? 8) * 3600)) : null,
                    'working_hours' => ($dayData['status'] ?? 'present') === 'present' ? ($dayData['working_hours'] ?? 8) : 0,
                    'overtime_hours' => ($dayData['status'] ?? 'present') === 'present' ? ($dayData['overtime_hours'] ?? 0) : 0,
                    'notes' => $dayData['notes'] ?? null,
                    'marked_by' => auth()->id(),
                    'marked_by_type' => 'company'
                ];

                // Check if attendance already exists for this labour and date
                $existingAttendance = $this->AttendanceRepository->findWhere([
                    'company_id' => $companyId,
                    'labour_id' => $labourId,
                    'attendance_date' => $date
                ])->first();

                if ($existingAttendance) {
                    // Update existing attendance
                    $updatedAttendance = $this->AttendanceRepository->update($existingAttendance->id, $data);
                    $results['results'][] = [
                        'date' => $date,
                        'action' => 'updated',
                        'attendance_id' => $updatedAttendance->id,
                        'status' => 'success'
                    ];
                } else {
                    // Create new attendance
                    $newAttendance = $this->AttendanceRepository->create($data);
                    $results['results'][] = [
                        'date' => $date,
                        'action' => 'created',
                        'attendance_id' => $newAttendance->id,
                        'status' => 'success'
                    ];
                }

                $results['success_count']++;
            } catch (\Exception $e) {
                $results['error_count']++;
                $results['results'][] = [
                    'date' => $date,
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get attendance summary for a company for an entire month
     */
    public function getMonthlyAttendanceSummary(int $companyId, string $yearMonth): array
    {
        // Parse year and month (YYYY-MM format)
        $dateParts = explode('-', $yearMonth);
        $year = (int)$dateParts[0];
        $month = (int)$dateParts[1];

        // Get start and end dates of the month
        $startDate = date('Y-m-01', strtotime("$year-$month-01"));
        $endDate = date('Y-m-t', strtotime("$year-$month-01"));

        $attendances = $this->AttendanceRepository->findWhere([
            'company_id' => $companyId
        ])->filter(function ($attendance) use ($startDate, $endDate) {
            return $attendance->attendance_date >= $startDate && $attendance->attendance_date <= $endDate;
        });

        // Get working days in the month
        $workingDays = $this->getWorkingDaysInMonth($year, $month);
        $totalWorkingDays = count($workingDays);

        $summary = [
            'month' => $yearMonth,
            'month_name' => date('F Y', strtotime("$year-$month-01")),
            'total_working_days' => $totalWorkingDays,
            'total_labours' => 0, // This would need to be calculated from labours table
            'marked_attendance_records' => $attendances->count(),
            'present_count' => 0,
            'absent_count' => 0,
            'half_day_count' => 0,
            'total_working_hours' => 0,
            'total_overtime_hours' => 0,
            'average_daily_attendance' => 0
        ];

        foreach ($attendances as $attendance) {
            if ($attendance->status === 'present') {
                $summary['present_count']++;
            } elseif ($attendance->status === 'absent') {
                $summary['absent_count']++;
            } elseif ($attendance->status === 'half_day') {
                $summary['half_day_count']++;
            }

            $summary['total_working_hours'] += $attendance->working_hours;
            $summary['total_overtime_hours'] += $attendance->overtime_hours;
        }

        // Calculate average daily attendance
        if ($totalWorkingDays > 0) {
            $summary['average_daily_attendance'] = round(($summary['present_count'] + $summary['half_day_count'] * 0.5) / $totalWorkingDays * 100, 2);
        }

        return $summary;
    }

    /**
     * Get all working days in a month (excluding Sundays)
     */
    private function getWorkingDaysInMonth(int $year, int $month): array
    {
        $workingDays = [];
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $dayOfWeek = date('w', strtotime($date)); // 0 = Sunday, 6 = Saturday

            // Exclude Sundays (0) - you can modify this to exclude other days
            if ($dayOfWeek !== 0) {
                $workingDays[] = $date;
            }
        }

        return $workingDays;
    }
}
