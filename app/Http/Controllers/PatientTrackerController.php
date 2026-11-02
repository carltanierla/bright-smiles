<?php

namespace App\Http\Controllers;

use App\Models\PatientTracker;
use Illuminate\Http\Request;

class PatientTrackerController extends Controller
{
    /**
     * Display a listing of the patient records.
     */
    public function index()
    {
        $patients = PatientTracker::orderBy('created_at', 'desc')->get();
        return response()->json($patients);
    }

    /**
     * Store a newly created patient record in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'patient_id' => 'nullable|string|max:255',
            'agent' => 'nullable|string|max:255',
            'client_name' => 'required|string|max:255',
            'quotes_given' => 'nullable|string|in:Yes,No',
            'date_of_appointment' => 'nullable|date',
            'deposit' => 'nullable|numeric',
            'product_service' => 'nullable|string|max:255',
            'client_status' => 'nullable|string|max:255',
            'priority' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:255',
            'referral' => 'nullable|string|max:255',
            'payment' => 'nullable|string|max:255',
            'notes_in_ot' => 'nullable|string|in:Yes,No',
            'labworks_supplier' => 'nullable|string|max:255',
            'comment' => 'nullable|string',
        ]);

        $patient = PatientTracker::create($validatedData);

        return response()->json([
            'message' => 'Patient record created successfully',
            'data' => $patient
        ], 201);
    }

    /**
     * Update the specified patient record.
     */
    public function update(Request $request, $id)
    {
        $patient = PatientTracker::findOrFail($id);

        $validatedData = $request->validate([
            'patient_id' => 'nullable|string|max:255',
            'agent' => 'nullable|string|max:255',
            'client_name' => 'sometimes|required|string|max:255', 
            'quotes_given' => 'nullable|string|in:Yes,No',
            'date_of_appointment' => 'nullable|date',
            'deposit' => 'nullable|numeric',
            'product_service' => 'nullable|string|max:255',
            'client_status' => 'nullable|string|max:255',
            'priority' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:255',
            'referral' => 'nullable|string|max:255',
            'payment' => 'nullable|string|max:255',
            'notes_in_ot' => 'nullable|string|in:Yes,No',
            'labworks_supplier' => 'nullable|string|max:255',
            'comment' => 'nullable|string',
        ]);

        $patient->update($validatedData);

        return response()->json([
            'message' => 'Patient record updated successfully',
            'data' => $patient
        ]);
    }

    /**
     * Remove the specified patient record.
     */
    public function destroy($id)
    {
        $patient = PatientTracker::findOrFail($id);
        $patient->delete();

        return response()->json([
            'message' => 'Patient record deleted successfully'
        ]);
    }

    public function show()
    {

    }
}