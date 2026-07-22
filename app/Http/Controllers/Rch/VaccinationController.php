<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Vaccination;
use Illuminate\Http\Request;

class VaccinationController extends Controller
{
    public function show(Child $child, Vaccination $vaccination)
    {
        $vaccination->load('rchUser');
        return view('rch.vaccinations.show', compact('child', 'vaccination'));
    }

    public function create(Child $child)
    {
        return view('rch.vaccinations.create', compact('child'));
    }

    public function store(Request $request, Child $child)
    {
        $validated = $request->validate([
            'vaccine_name'        => 'required|string|max:255',
            'date_given'          => 'required|date',
            'dose_number'         => 'nullable|integer|min:1',
            'scheduled_age_weeks'  => 'nullable|integer|min:0',
            'scheduled_age_months' => 'nullable|integer|min:0',
            'next_due'            => 'nullable|date|after:date_given',
            'batch_number'        => 'nullable|string|max:100',
            'notes'               => 'nullable|string',
        ]);

        $validated['rch_user_id'] = auth()->id();

        $child->vaccinations()->create($validated);

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record saved successfully'));
    }

    public function edit(Child $child, Vaccination $vaccination)
    {
        return view('rch.vaccinations.edit', compact('child', 'vaccination'));
    }

    public function update(Request $request, Child $child, Vaccination $vaccination)
    {
        $validated = $request->validate([
            'vaccine_name'        => 'required|string|max:255',
            'date_given'          => 'required|date',
            'dose_number'         => 'nullable|integer|min:1',
            'scheduled_age_weeks'  => 'nullable|integer|min:0',
            'scheduled_age_months' => 'nullable|integer|min:0',
            'next_due'            => 'nullable|date|after:date_given',
            'batch_number'        => 'nullable|string|max:100',
            'notes'               => 'nullable|string',
        ]);

        $vaccination->update($validated);

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record saved successfully'));
    }

    public function destroy(Child $child, Vaccination $vaccination)
    {
        $vaccination->delete();
        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record deleted successfully'));
    }
}