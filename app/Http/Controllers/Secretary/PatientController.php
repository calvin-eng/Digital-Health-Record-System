<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
            'name' => 'required|string|max:255',
            'dob' => 'required|date|before:today',
            'gender' => 'required|in:female,male',
            'patient_category' => 'sometimes|in:antenatal,postnatal',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'next_of_kin' => 'nullable|string|max:255',
            'next_of_kin_phone' => 'nullable|string|max:20',
            'medical_notes' => 'nullable|string',
            // Child fields mirror Rch\ChildController@store validation and are
            // only required when the patient is being registered as postnatal.
            'child_name' => 'required_if:patient_category,postnatal|string|max:255',
            'child_dob' => 'required_if:patient_category,postnatal|date|before_or_equal:today',
            'child_gender' => 'required_if:patient_category,postnatal|in:male,female',
            'child_birth_weight_kg' => 'nullable|numeric',
            'child_notes' => 'nullable|string',
        ]);

        // Generate + insert inside a retry loop: the row lock serializes concurrent
        // registrations, but the unique constraint on reg_number is the final
        // safety net if two requests somehow compute the same number anyway.
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $patient = DB::transaction(function () use ($validated) {
                    $patientData = Arr::except($validated, ['child_name', 'child_dob', 'child_gender', 'child_birth_weight_kg', 'child_notes']);
                    $patientData['reg_number'] = $this->generateRegNumber();
                    $patient = Patient::create($patientData);

                    // A postnatal registration is incomplete without a child, so the
                    // patient and child are created atomically in the same transaction.
                    if (($validated['patient_category'] ?? 'antenatal') === 'postnatal') {
                        $patient->children()->create([
                            'name' => $validated['child_name'],
                            'dob' => $validated['child_dob'],
                            'gender' => $validated['child_gender'],
                            'birth_weight_kg' => $validated['child_birth_weight_kg'] ?? null,
                            'notes' => $validated['child_notes'] ?? null,
                        ]);
                    }

                    return $patient;
                });

                return redirect()->route('secretary.patients.index')
                    ->with('success', __('Patient registered successfully'));
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === 3) {
                    throw $e;
                }
            }
        }
    }

    public function show(Patient $patient)
    {
        $patient->load(['children', 'appointments', 'maternalRecords']);

        return view('secretary.patients.show', compact('patient'));
    }

    public function edit(Patient $patient)
    {
        return view('secretary.patients.edit', compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'required|date|before:today',
            'gender' => 'required|in:female,male',
            'patient_category' => 'sometimes|in:antenatal,postnatal',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'next_of_kin' => 'nullable|string|max:255',
            'next_of_kin_phone' => 'nullable|string|max:20',
            'medical_notes' => 'nullable|string',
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
        $year = now()->year;
        $prefix = 'RCH-'.$year.'-';

        // Use the highest existing number (including soft-deleted rows, which still
        // hold their reg_number in the unique index) rather than count()+1, so gaps
        // from deleted patients can never produce a duplicate.
        $latest = Patient::withTrashed()
            ->where('reg_number', 'like', $prefix.'%')
            ->orderByDesc('reg_number')
            ->lockForUpdate()
            ->first();

        $next = $latest
            ? ((int) substr($latest->reg_number, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
