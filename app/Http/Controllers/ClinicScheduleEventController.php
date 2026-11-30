<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ClinicScheduleEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClinicScheduleEventController extends Controller
{
    private const ALLOWED_CATEGORIES = [
        'holiday',
        'school_break',
        'dr_kim_pang',
        'dr_tai_away',
        'applecross_day',
    ];

    public function index(Request $request): Response
    {
        $year = (int) $request->input('year', now()->year);

        $events = ClinicScheduleEvent::query()
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->map(fn (ClinicScheduleEvent $event) => $event->toCalendarArray())
            ->values();

        return Inertia::render('Admin/Calendar', [
            'initialEvents' => $events,
            'initialYear' => $year,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        ClinicScheduleEvent::create($validated);

        return back()->with('success', 'Clinic schedule block added.');
    }

    public function update(Request $request, ClinicScheduleEvent $calendarEvent): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $calendarEvent->update($validated);

        return back()->with('success', 'Clinic schedule block updated.');
    }

    public function destroy(ClinicScheduleEvent $calendarEvent): RedirectResponse
    {
        $calendarEvent->delete();

        return back()->with('success', 'Clinic schedule block removed.');
    }

    private function validatePayload(Request $request): array
    {
        $request->merge([
            'start_date' => $request->input('start_date', $request->input('startDate')),
            'end_date' => $request->input('end_date', $request->input('endDate')),
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:' . implode(',', self::ALLOWED_CATEGORIES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}