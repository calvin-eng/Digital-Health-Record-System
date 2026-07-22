<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\MaternalRecord;
use Illuminate\Http\Request;

class MaternalRecordController extends Controller
{
    public function show(Patient $patient, MaternalRecord $record)
    {
        $record->load('rchUser');
        return view('rch.records.show', compact('patient', 'record'));
    }

    public function create(Patient $patient)
    {
        return view('rch.records.create', compact('patient'));
    }

    public function store(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'visit_date'      => 'required|date',
            'visit_type'      => 'required|in:antenatal,postnatal,general',
            'gestation_weeks' => 'nullable|integer|min:1|max:45',
            'weight_kg'       => 'nullable|numeric',
            'blood_pressure'  => 'nullable|string|max:20',
            'hemoglobin'      => 'nullable|string|max:20',
            'diagnosis'       => 'nullable|string',
            'treatment'       => 'nullable|string',
            'notes'           => 'nullable|string',
        ]);

        $validated['rch_user_id'] = auth()->id();

        $patient->maternalRecords()->create($validated);

        return redirect()->route('rch.patients.show', $patient)
            ->with('success', __('Record saved successfully'));
    }

    public function edit(Patient $patient, MaternalRecord $record)
    {
        return view('rch.records.edit', compact('patient', 'record'));
    }

    public function update(Request $request, Patient $patient, MaternalRecord $record)
    {
        $validated = $request->validate([
            'visit_date'      => 'required|date',
            'visit_type'      => 'required|in:antenatal,postnatal,general',
            'gestation_weeks' => 'nullable|integer|min:1|max:45',
            'weight_kg'       => 'nullable|numeric',
            'blood_pressure'  => 'nullable|string|max:20',
            'hemoglobin'      => 'nullable|string|max:20',
            'diagnosis'       => 'nullable|string',
            'treatment'       => 'nullable|string',
            'notes'           => 'nullable|string',
        ]);

        $record->update($validated);

        return redirect()->route('rch.patients.show', $patient)
            ->with('success', __('Record saved successfully'));
    }

    public function destroy(Patient $patient, MaternalRecord $record)
    {
        $record->delete();
        return redirect()->route('rch.patients.show', $patient)
            ->with('success', __('Record deleted successfully'));
    }
}