<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PerformanceLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $uploaded = $this->storeUploadedFiles($request);

        $validated['attachments'] = $uploaded;

        PerformanceLog::create($validated);

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record saved.');
    }

    public function update(Request $request, PerformanceLog $performanceLog): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        // Existing attachment paths the client chose to keep
        $keptPaths = $request->input('existing_attachment_paths', []);
        $currentAttachments = $performanceLog->attachments ?? [];

        $remaining = [];
        foreach ($currentAttachments as $fileMeta) {
            if (in_array($fileMeta['path'] ?? '', $keptPaths, true)) {
                $remaining[] = $fileMeta;
            } elseif (!empty($fileMeta['path'])) {
                Storage::disk('public')->delete($fileMeta['path']);
            }
        }

        $newlyUploaded = $this->storeUploadedFiles($request);
        $validated['attachments'] = array_values(array_merge($remaining, $newlyUploaded));

        $performanceLog->update($validated);

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record updated.');
    }

    public function destroy(PerformanceLog $performanceLog): RedirectResponse
    {
        foreach ($performanceLog->attachments ?? [] as $fileMeta) {
            if (!empty($fileMeta['path'])) {
                Storage::disk('public')->delete($fileMeta['path']);
            }
        }

        $performanceLog->delete();

        return redirect()
            ->route('admin.kpi-monitoring.index')
            ->with('success', 'Performance record removed.');
    }

    private function storeUploadedFiles(Request $request): array
    {
        $saved = [];

        if (!$request->hasFile('attachments')) {
            return $saved;
        }

        foreach ($request->file('attachments') as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }

            $path = $file->store('performance-logs', 'public');

            $saved[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];
        }

        return $saved;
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
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'], // 10MB max per file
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
