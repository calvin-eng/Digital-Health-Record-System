<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index()
    {
        $patients = Patient::latest()->paginate(15);
        return view('secretary.patients.index', compact('patients'));
    }

    public function create()
    {
        return view('secretary.patients.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            'dob'                => 'required|date|before:today',
            'gender'             => 'required|in:female,male',
            'phone'              => 'nullable|string|max:20',
            'address'            => 'nullable|string',
            'next_of_kin'        => 'nullable|string|max:255',
            'next_of_kin_phone'  => 'nullable|string|max:20',
            'medical_notes'      => 'nullable|string',
        ]);

        $validated['reg_number'] = $this->generateRegNumber();

        Patient::create($validated);

        return redirect()->route('secretary.patients.index')
            ->with('success', __('Patient registered successfully'));
    }

    public function show(Patient $patient)
    {
        $patient->load(['children', 'maternalRecords.rchUser', 'appointments']);
        return view('secretary.patients.show', compact('patient'));
    }

    public function edit(Patient $patient)
    {
        return view('secretary.patients.edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            'dob'                => 'required|date|before:today',
            'gender'             => 'required|in:female,male',
            'phone'              => 'nullable|string|max:20',
            'address'            => 'nullable|string',
            'next_of_kin'        => 'nullable|string|max:255',
            'next_of_kin_phone'  => 'nullable|string|max:20',
            'medical_notes'      => 'nullable|string',
        ]);

        $patient->update($validated);

        return redirect()->route('secretary.patients.index')
            ->with('success', __('Patient updated successfully'));
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();
        return redirect()->route('secretary.patients.index')
            ->with('success', __('Patient deleted successfully'));
    }

    private function generateRegNumber(): string
    {
        $year  = now()->year;
        $last  = Patient::whereYear('created_at', $year)->count() + 1;
        return 'RCH-' . $year . '-' . str_pad($last, 4, '0', STR_PAD_LEFT);
    }
}