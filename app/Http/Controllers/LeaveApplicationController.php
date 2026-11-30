<?php

namespace App\Http\Controllers;

use App\Models\LeaveApplication;
use App\Models\TimeLog;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class LeaveApplicationController extends Controller
{
    public function index()
    {
        $admin = Auth::guard('admin')->user();
        $isManager = in_array($admin->role, ['admin', 'superadmin']);

        $query = LeaveApplication::with(['staff:id,name,email,role', 'reviewer:id,name'])
            ->latest();

        if (!$isManager) {
            $query->where('admin_id', $admin->id);
        }

        return Inertia::render('Admin/TimeClock', [
            'leaveApplications' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'leave_type' => ['required', 'string', 'in:Vacation Leave,Sick Leave,Emergency Leave,Personal Leave,Bereavement Leave,Unpaid Leave'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'is_half_day' => ['boolean'],
            'reason' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $daysCount = $startDate->diffInDays($endDate) + 1;

        // Calculate daily hours from start_time and end_time
        $tStart = Carbon::createFromFormat('H:i', $validated['start_time']);
        $tEnd = Carbon::createFromFormat('H:i', $validated['end_time']);
        if ($tEnd->lessThanOrEqualTo($tStart)) {
            $tEnd->addDay();
        }
        $hoursPerDay = round($tStart->diffInMinutes($tEnd) / 60, 2);

        $isHalfDay = (bool) ($validated['is_half_day'] ?? false);
        $totalHours = round($hoursPerDay * $daysCount, 2);
        $totalDays = $isHalfDay
            ? round($totalHours / 8, 2)
            : round($totalHours / 8, 2);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'public');
        }

        LeaveApplication::create([
            'admin_id' => $admin->id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'total_days' => $totalDays,
            'total_hours' => $totalHours,
            'is_half_day' => $isHalfDay,
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Hourly leave application submitted successfully.');
    }

    public function updateStatus(Request $request, LeaveApplication $leaveApplication)
    {
        $admin = Auth::guard('admin')->user();

        if (!in_array($admin->role, ['admin', 'superadmin'])) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,pending'],
            'admin_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $leaveApplication->update([
            'status' => $validated['status'],
            'admin_remarks' => $validated['admin_remarks'] ?? null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // When approved (and paid leave), add hours to time_logs so payroll includes them
        if ($validated['status'] === 'approved' && $leaveApplication->leave_type !== 'Unpaid Leave') {
            $period = CarbonPeriod::create($leaveApplication->start_date, $leaveApplication->end_date);
            $dayCount = max(1, iterator_count($period));
            $dailyHours = round(((float) $leaveApplication->total_hours) / $dayCount, 2);

            foreach ($period as $date) {
                $dateStr = $date->toDateString();
                $exists = TimeLog::where('admin_id', $leaveApplication->admin_id)
                    ->where('log_date', $dateStr)
                    ->where('punctuality_status', 'Leave')
                    ->exists();

                if (!$exists) {
                    TimeLog::create([
                        'admin_id' => $leaveApplication->admin_id,
                        'log_date' => $dateStr,
                        'clock_in' => strtoupper($leaveApplication->leave_type) . " ({$leaveApplication->start_time})",
                        'break_out' => '-',
                        'break_in' => '-',
                        'clock_out' => $leaveApplication->end_time ?? '-',
                        'total_hours' => $dailyHours,
                        'punctuality_status' => 'Leave',
                        'notes' => "Approved {$leaveApplication->leave_type} ({$leaveApplication->start_time}-{$leaveApplication->end_time})",
                    ]);
                }
            }
        }

        return back()->with('success', 'Leave application status updated.');
    }

    public function destroy(LeaveApplication $leaveApplication)
    {
        $admin = Auth::guard('admin')->user();
        $isManager = in_array($admin->role, ['admin', 'superadmin']);

        if (!$isManager && ($leaveApplication->admin_id !== $admin->id || $leaveApplication->status !== 'pending')) {
            abort(403, 'You can only cancel your own pending applications.');
        }

        if ($leaveApplication->attachment_path) {
            Storage::disk('public')->delete($leaveApplication->attachment_path);
        }

        $leaveApplication->delete();

        return back()->with('success', 'Leave application removed.');
    }
}