<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $patients = Patient::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('reg_number', 'like', '%'.$request->q.'%');
                });
            })
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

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