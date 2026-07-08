<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;

class PortalController extends Controller
{
    public function records()
    {
        $patient = auth()->user()->patient()->with([
            'children.vaccinations',
            'maternalRecords',
        ])->first();

        return view('parent.records', compact('patient'));
    }

    public function appointments()
    {
        $patient = auth()->user()->patient;
        $appointments = $patient
            ? $patient->appointments()->orderBy('scheduled_at')->get()
            : collect();

        return view('parent.appointments', compact('appointments', 'patient'));
    }
}