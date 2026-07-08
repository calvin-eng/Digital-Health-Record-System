<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Services\ChildHealthSummaryService;

class PortalController extends Controller
{
    private function verifyChildBelongsToParent(Child $child): Child
    {
        $patient = auth()->user()->patient;

        abort_if(!$patient || $child->patient_id !== $patient->id, 403);

        return $child;
    }

    public function childCard(Child $child)
    {
        $this->verifyChildBelongsToParent($child);

        $child->load([
            'vaccinations',
            'childGrowthRecords',
            'childVitaminRecords',
            'childDewormingRecords',
            'patient.user',
        ]);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);

        return view('parent.child-card', compact('child', 'summary'));
    }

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