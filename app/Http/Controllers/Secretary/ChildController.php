<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    public function create(Patient $patient)
    {
        return view('secretary.patients.children.create', compact('patient'));
    }

    public function store(Request $request, Patient $patient)
    {
        // Mirrors Rch\ChildController@store validation exactly - the children
        // table carries no RCH-specific fields.
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'required|date|before_or_equal:today',
            'gender' => 'required|in:male,female',
            'birth_weight_kg' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $patient->children()->create($validated);

        return redirect()->route('secretary.patients.show', $patient)
            ->with('success', __('Child record added.'));
    }
}
