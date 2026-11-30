<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PerformanceLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PerformanceLogController extends Controller
{
    public function index(): Response
    {
        $logs = PerformanceLog::query()
            ->orderBy('review_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return Inertia::render('Admin/KpiMonitoring', [
            'logs' => $logs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        PerformanceLog::create($validated);

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record saved.');
    }

    public function update(Request $request, PerformanceLog $performanceLog): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $performanceLog->update($validated);

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record updated.');
    }

    public function destroy(PerformanceLog $performanceLog): RedirectResponse
    {
        $performanceLog->delete();

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record removed.');
    }

    private function validatePayload(Request $request): array
    {
        $data = $request->validate([
            'record_type' => ['required', Rule::in(['coaching', 'ncr'])],
            'ncr_number' => ['nullable', 'string', 'max:50'],
            'review_date' => ['required', 'date'],
            'staff_name' => ['required', 'string', 'max:120'],
            'staff_code' => ['nullable', 'string', 'max:10'],
            'reviewer_name' => ['nullable', 'string', 'max:120'],
            'reviewer_code' => ['required', 'string', 'max:10'],
            'material_guide' => ['nullable', 'string', 'max:255'],
            'topic_title' => ['required', 'string', 'max:255'],
            'performance_concerns' => ['required', 'string'],
            'actionable_steps' => ['required', 'array', 'min:1'],
            'actionable_steps.*' => ['required', 'string', 'max:1000'],
            'improvement_area' => ['nullable', 'string'],
            'workload_balance' => ['nullable', 'string'],
            'employee_feedback' => ['nullable', 'string'],
            'manager_feedback' => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['open', 'follow_up', 'resolved'])],
            'severity' => ['nullable', Rule::in(['low', 'medium', 'high'])],
        ]);

        $data['staff_code'] = strtoupper(
            $data['staff_code'] ?? substr($data['staff_name'], 0, 2)
        );
        $data['reviewer_code'] = strtoupper($data['reviewer_code']);
        $data['topic_title'] = strtoupper($data['topic_title']);
        $data['severity'] = $data['severity'] ?? 'medium';

        return $data;
    }
}