<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Services\ChildHealthSummaryService;
use Barryvdh\DomPDF\Facade\Pdf;

class ChildPdfController extends Controller
{
    private function verifyChildBelongsToParent(Child $child): Child
    {
        $patient = auth()->user()->patient;

        abort_if(!$patient || $child->patient_id !== $patient->id, 403);

        return $child;
    }

    public function summary(Child $child)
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
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.child-summary', compact('child', 'summary', 'today'));

        return $pdf->download('health-summary.pdf');
    }

    public function vaccinations(Child $child)
    {
        $this->verifyChildBelongsToParent($child);

        $child->load(['vaccinations', 'patient.user']);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.child-vaccinations', compact('child', 'summary', 'today'));

        return $pdf->download('vaccination-record.pdf');
    }

    public function growth(Child $child)
    {
        $this->verifyChildBelongsToParent($child);

        $child->load(['childGrowthRecords', 'patient.user']);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.child-growth', compact('child', 'summary', 'today'));

        return $pdf->download('growth-report.pdf');
    }
}
