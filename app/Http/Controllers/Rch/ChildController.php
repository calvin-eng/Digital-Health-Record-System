<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Child;
use App\Services\ChildHealthSummaryService;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    public function show(Patient $patient, Child $child)
    {
        $child->load([
            'vaccinations',
            'childGrowthRecords',
            'childVitaminRecords',
            'childDewormingRecords',
            'patient.user',
        ]);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);

        return view('rch.children.show', compact('child', 'summary'));
    }

    public function create(Patient $patient)
    {
        return view('rch.children.create', compact('patient'));
    }

    public function store(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'dob'             => 'required|date|before_or_equal:today',
            'gender'          => 'required|in:male,female',
            'birth_weight_kg' => 'nullable|numeric',
            'notes'           => 'nullable|string',
        ]);

        $patient->children()->create($validated);

        return redirect()->route('rch.patients.show', $patient)
            ->with('success', 'Child record added.');
    }

    public function edit(Patient $patient, Child $child)
    {
        return view('rch.children.edit', compact('patient', 'child'));
    }

    public function update(Request $request, Patient $patient, Child $child)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'dob'             => 'required|date|before_or_equal:today',
            'gender'          => 'required|in:male,female',
            'birth_weight_kg' => 'nullable|numeric',
            'notes'           => 'nullable|string',
        ]);

        $child->update($validated);

        return redirect()->route('rch.patients.show', $patient)
            ->with('success', 'Child record updated.');
    }

    public function destroy(Patient $patient, Child $child)
    {
        $child->delete();
        return redirect()->route('rch.patients.show', $patient)
            ->with('success', 'Child record deleted.');
    }
}