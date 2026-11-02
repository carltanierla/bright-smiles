<?php

namespace App\Http\Controllers;

use App\Models\MonthlyRecall;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MonthlyRecallController extends Controller
{
    public function index(Request $request)
    {
        $recalls = MonthlyRecall::query()
            ->orderBy('year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return Inertia::render('Admin/MonthlyRecallList', [
            'recalls' => $recalls,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|integer',
            'month' => 'required|string|max:255',
            'patient_num' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'details' => 'required|string|max:255',
            'status' => 'required|in:CONFIRMED,FOR FOLLOW UP,NP Not Schedul',
            'location' => 'nullable|string|max:255',
            'doctor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'first_week' => 'nullable|string',
            'second_week' => 'nullable|string',
            'third_week' => 'nullable|string',
            'fourth_week' => 'nullable|string',
        ]);

        MonthlyRecall::create($validated);

        return redirect()->back()->with('success', 'Recall entry added successfully.');
    }

    public function update(Request $request, MonthlyRecall$monthlyRecall)
    {
        $validated =$request->validate([
            'year' => 'sometimes|integer',
            'month' => 'sometimes|string|max:255',
            'patient_num' => 'nullable|string|max:255',
            'name' => 'sometimes|string|max:255',
            'contact' => 'sometimes|string|max:255',
            'details' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:CONFIRMED,FOR FOLLOW UP,NP Not Schedul',
            'location' => 'nullable|string|max:255',
            'doctor' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'first_week' => 'nullable|string',
            'second_week' => 'nullable|string',
            'third_week' => 'nullable|string',
            'fourth_week' => 'nullable|string',
        ]);

        $monthlyRecall->update($validated);

        return response()->json([
            'message' => 'Recall entry updated successfully.',
            'recall' => $monthlyRecall,
        ]);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'recalls' => 'required|array',
            'recalls.*.year' => 'required|integer',
            'recalls.*.month' => 'required|string|max:255',
            'recalls.*.patient_num' => 'nullable|string|max:255',
            'recalls.*.name' => 'required|string|max:255',
            'recalls.*.contact' => 'required|string|max:255',
            'recalls.*.details' => 'required|string|max:255',
            'recalls.*.status' => 'required|in:CONFIRMED,FOR FOLLOW UP,NP Not Schedul',
            'recalls.*.location' => 'nullable|string|max:255',
            'recalls.*.doctor' => 'nullable|string|max:255',
            'recalls.*.notes' => 'nullable|string',
            'recalls.*.first_week' => 'nullable|string',
            'recalls.*.second_week' => 'nullable|string',
            'recalls.*.third_week' => 'nullable|string',
            'recalls.*.fourth_week' => 'nullable|string',
        ]);

        foreach ($validated['recalls'] as $recallData) {
            // Prevent duplicates: Match by patient_num, year, and month if patient_num exists
            if (!empty($recallData['patient_num'])) {
                MonthlyRecall::updateOrCreate(
                    [
                        'patient_num' => $recallData['patient_num'],
                        'year' => $recallData['year'],
                        'month' => $recallData['month'],
                    ],
                    $recallData
                );
            } else {
                // Fallback for records without patient number
                MonthlyRecall::create($recallData);
            }
        }

        return redirect()->back()->with('success', 'Recall entries imported successfully without duplicates.');
    }
}