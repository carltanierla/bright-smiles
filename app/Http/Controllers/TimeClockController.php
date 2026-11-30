<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\LeaveApplication;
use App\Models\TimeLog;
use App\Models\Timesheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TimeClockController extends Controller
{
    public function index()
    {
        $currentAdmin = Auth::guard('admin')->user();
        $isManager = in_array($currentAdmin->role, ['admin', 'superadmin']);

        $allStaff = Admin::query()
            ->select('id', 'name', 'email', 'role')
            ->orderBy('name')
            ->get();

        $logsQuery = TimeLog::with('staff:id,name,email,role')
            ->orderByDesc('log_date')
            ->orderByDesc('id');

        if (!$isManager) {
            $logsQuery->where('admin_id', $currentAdmin->id);
        }
        $rawLogs = $logsQuery->get();

        $todayStr = now()->toDateString();
        $staffList = $allStaff->map(function (Admin $staff) use ($rawLogs, $todayStr) {
            $todayLogs = $rawLogs->filter(function (TimeLog $log) use ($staff, $todayStr) {
                return (int) $log->admin_id === (int) $staff->id
                    && Carbon::parse($log->log_date)->toDateString() === $todayStr;
            });

            $openShift = $todayLogs->first(fn (TimeLog $log) => is_null($log->clock_out));
            $status = 'clocked_out';
            $clockInTime = null;
            $breakStartTime = null;

            if ($openShift) {
                $clockInTime = $openShift->clock_in;
                if ($openShift->break_out && !$openShift->break_in) {
                    $status = 'on_break';
                    $breakStartTime = $openShift->break_out;
                } else {
                    $status = 'clocked_in';
                }
            }

            $hoursSum = round((float) $todayLogs->sum('total_hours'), 2);
            $hrs = (int) floor($hoursSum);
            $mins = (int) round(($hoursSum - $hrs) * 60);

            $initials = collect(explode(' ', trim($staff->name)))
                ->filter()
                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');

            return [
                'id' => $staff->id,
                'name' => $staff->name,
                'role' => $staff->role,
                'avatar_initials' => $initials ?: 'ST',
                'status' => $status,
                'clock_in_time' => $clockInTime,
                'break_start_time' => $breakStartTime,
                'total_hours_today' => sprintf('%02dh %02dm', $hrs, $mins),
            ];
        });

        $leaveQuery = LeaveApplication::with(['staff:id,name,email,role', 'reviewer:id,name'])->latest();
        if (!$isManager) {
            $leaveQuery->where('admin_id', $currentAdmin->id);
        }
        $leaveApplications = $leaveQuery->get();

        $timesheetQuery = Timesheet::with('staff:id,name,email,role')
            ->orderByDesc('payroll_end')
            ->orderBy('employee_name');

        if (!$isManager) {
            $timesheetQuery->where('admin_id', $currentAdmin->id);
        }

        $timesheets = $timesheetQuery->get()->map(function (Timesheet $sheet) use ($rawLogs) {
            $entries = $rawLogs
                ->filter(function (TimeLog $log) use ($sheet) {
                    $logDate = Carbon::parse($log->log_date);
                    return (int) $log->admin_id === (int) $sheet->admin_id
                        && $logDate->betweenIncluded(
                            Carbon::parse($sheet->payroll_start),
                            Carbon::parse($sheet->payroll_end)
                        );
                })
                ->sortBy('log_date')
                ->values()
                ->map(function (TimeLog $log) {
                    return [
                        'id' => $log->id,
                        'date' => Carbon::parse($log->log_date)->format('d/m/Y'),
                        'clock_in' => $log->clock_in ?? '-',
                        'break_out' => $log->break_out ?? '-',
                        'break_in' => $log->break_in ?? '-',
                        'clock_out' => $log->clock_out ?? '-',
                        'total_hours' => (float) $log->total_hours,
                    ];
                });

            $loggedHours = round($entries->sum('total_hours'), 2);
            $overtimeHours = round((float) $sheet->overtime_hours, 2);
            $hourlyRate = round((float) $sheet->hourly_rate, 2);
            $overtimeMultiplier = 1.5;

            $regularPay = round($loggedHours * $hourlyRate, 2);
            $overtimePay = round($overtimeHours * $hourlyRate * $overtimeMultiplier, 2);
            $grossPay = round($regularPay + $overtimePay, 2);
            $bonus = round((float) $sheet->bonus, 2);
            $deductions = round((float) $sheet->deductions, 2);
            $netPay = round($grossPay + $bonus - $deductions, 2);
            $totalHoursWorked = round($loggedHours + $overtimeHours, 2);

            return [
                'id' => $sheet->id,
                'admin_id' => $sheet->admin_id,
                'role' => $sheet->staff?->role ?? 'user',
                'employee_name' => $sheet->employee_name,
                'payroll_period_start' => Carbon::parse($sheet->payroll_start)->format('d/m/Y'),
                'payroll_period_end' => Carbon::parse($sheet->payroll_end)->format('d/m/Y'),
                'payroll_date' => Carbon::parse($sheet->payroll_date)->format('d/m/Y'),
                'bank_name' => $sheet->bank_name ?? '—',
                'account_number' => $sheet->account_number ?? '—',
                'hourly_rate' => $hourlyRate,
                'position' => $sheet->position ?? 'Staff',
                'logged_hours' => $loggedHours,
                'total_hours_worked' => $totalHoursWorked,
                'regular_pay' => $regularPay,
                'overtime_hours' => $overtimeHours,
                'overtime_pay' => $overtimePay,
                'gross_pay' => $grossPay,
                'bonus' => $bonus,
                'deductions' => $deductions,
                'net_pay' => $netPay,
                'prepared_by' => $sheet->prepared_by ?? '—',
                'approved_by' => $sheet->approved_by ?? 'Dr. Benjamin Tai',
                'entries' => $entries,
            ];
        });

        $formattedLogs = $rawLogs->map(function (TimeLog $log) {
            return [
                'id' => $log->id,
                'staff_id' => $log->admin_id,
                'staff_name' => $log->staff?->name ?? 'Staff Member',
                'role' => $log->staff?->role ?? 'user',
                'date' => Carbon::parse($log->log_date)->format('Y-m-d'),
                'time_in' => $log->clock_in ?? '—',
                'break_duration' => ($log->break_out && $log->break_in)
                    ? "{$log->break_out} - {$log->break_in}"
                    : ($log->break_out ? "Since {$log->break_out}" : '—'),
                'time_out' => $log->clock_out,
                'total_hours' => $log->clock_out ? "{$log->total_hours}h" : 'Active Shift',
                'status' => $log->punctuality_status,
                'notes' => $log->notes,
            ];
        });

        return Inertia::render('Admin/TimeClock', [
            'currentUser' => [
                'id' => $currentAdmin->id,
                'name' => $currentAdmin->name,
                'role' => $currentAdmin->role,
            ],
            'staffAccounts' => $allStaff,
            'staffList' => $staffList,
            'timeLogs' => $formattedLogs,
            'leaveApplications' => $leaveApplications,
            'timesheets' => $timesheets,
        ]);
    }

    public function storeTimesheet(Request $request)
    {
        $currentAdmin = Auth::guard('admin')->user();

        if (!in_array($currentAdmin->role, ['admin', 'superadmin'])) {
            abort(403, 'Only Admin or Superadmin can generate employee payroll timesheets.');
        }

        $validated = $request->validate([
            'admin_id' => ['required', 'integer', 'exists:admins,id'],
            'payroll_start' => ['required', 'date'],
            'payroll_end' => ['required', 'date', 'after_or_equal:payroll_start'],
            'payroll_date' => ['required', 'date'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'account_number' => ['nullable', 'string', 'max:120'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'position' => ['nullable', 'string', 'max:150'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'bonus' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'deductions' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'prepared_by' => ['nullable', 'string', 'max:150'],
            'approved_by' => ['nullable', 'string', 'max:150'],
        ]);

        $employee = Admin::findOrFail($validated['admin_id']);

        Timesheet::create([
            'admin_id' => $employee->id,
            'employee_name' => $employee->name,
            'payroll_start' => $validated['payroll_start'],
            'payroll_end' => $validated['payroll_end'],
            'payroll_date' => $validated['payroll_date'],
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'hourly_rate' => $validated['hourly_rate'],
            'position' => $validated['position'] ?? ucfirst($employee->role),
            'overtime_hours' => $validated['overtime_hours'] ?? 0,
            'bonus' => $validated['bonus'] ?? 0,
            'deductions' => $validated['deductions'] ?? 0,
            'prepared_by' => $validated['prepared_by'] ?? $currentAdmin->name,
            'approved_by' => $validated['approved_by'] ?? 'Dr. Benjamin Tai',
        ]);

        return back()->with('success', "Payroll timesheet created for {$employee->name}.");
    }

    public function punch(Request $request)
    {
        $currentAdmin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'action' => ['required', 'in:in,break_start,break_end,out'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $targetStaffId = (int) $currentAdmin->id;

        $now = now();
        $today = $now->toDateString();
        $timeFormatted = $now->format('H:i');

        $openLog = TimeLog::where('admin_id', $targetStaffId)
            ->where('log_date', $today)
            ->whereNull('clock_out')
            ->latest('id')
            ->first();

        if ($validated['action'] === 'in') {
            $isLate = $now->hour > 8 || ($now->hour === 8 && $now->minute > 35);

            TimeLog::create([
                'admin_id' => $targetStaffId,
                'log_date' => $today,
                'clock_in' => $timeFormatted,
                'punctuality_status' => $isLate ? 'Late' : 'On Time',
                'notes' => $validated['notes'] ?? null,
            ]);
        } elseif ($validated['action'] === 'break_start' && $openLog) {
            $openLog->update([
                'break_out' => $timeFormatted,
                'notes' => $validated['notes'] ?? $openLog->notes,
            ]);
        } elseif ($validated['action'] === 'break_end' && $openLog) {
            $openLog->update([
                'break_in' => $timeFormatted,
                'notes' => $validated['notes'] ?? $openLog->notes,
            ]);
        } elseif ($validated['action'] === 'out' && $openLog) {
            $hoursWorked = 8.0;
            if ($openLog->clock_in) {
                try {
                    $start = Carbon::createFromFormat('H:i', $openLog->clock_in);
                    $end = Carbon::createFromFormat('H:i', $timeFormatted);
                    if ($end->lessThan($start)) {
                        $end->addDay();
                    }
                    $minutes = $start->diffInMinutes($end);
                    if ($openLog->break_out && $openLog->break_in) {
                        $bStart = Carbon::createFromFormat('H:i', $openLog->break_out);
                        $bEnd = Carbon::createFromFormat('H:i', $openLog->break_in);
                        if ($bEnd->greaterThan($bStart)) {
                            $minutes = max(0, $minutes - $bStart->diffInMinutes($bEnd));
                        }
                    }
                    $hoursWorked = round($minutes / 60, 2);
                } catch (\Throwable $e) {
                    $hoursWorked = 8.0;
                }
            }

            $openLog->update([
                'clock_out' => $timeFormatted,
                'total_hours' => $hoursWorked,
                'punctuality_status' => 'Completed',
                'notes' => $validated['notes'] ?? $openLog->notes,
            ]);
        }

        return back()->with('success', 'Attendance log updated.');
    }
}