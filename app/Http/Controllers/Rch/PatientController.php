<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Patient;

class PatientController extends Controller
{
    public function index()
    {
        $patients = Patient::latest()->paginate(15);
        return view('rch.patients.index', compact('patients'));
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'children.vaccinations',
            'maternalRecords.rchUser',
            'appointments'
        ]);
        return view('rch.patients.show', compact('patient'));
    }
}