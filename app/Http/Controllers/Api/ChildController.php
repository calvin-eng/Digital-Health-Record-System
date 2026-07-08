<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Services\ChildHealthSummaryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    private function verifyOwnership(Request $request, Child $child): Child
    {
        $user = $request->user();

        abort_if($user->role !== 'parent', 403, 'Only parents can access this resource.');

        $patient = $user->patient;

        abort_if(!$patient || $child->patient_id !== $patient->id, 403, 'Child does not belong to this parent.');

        return $child;
    }

    public function healthSummary(Request $request, Child $child)
    {
        $this->verifyOwnership($request, $child);

        $child->load([
            'vaccinations',
            'childGrowthRecords',
            'childVitaminRecords',
            'childDewormingRecords',
            'patient.user',
        ]);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);

        return response()->json([
            'child' => [
                'id'            => $child->id,
                'name'          => $child->name,
                'dob'           => $child->dob->toDateString(),
                'age_in_months' => $child->age_in_months,
                'gender'        => $child->gender,
                'birth_weight'  => $child->birth_weight_kg,
            ],
            'summary' => $summary,
        ]);
    }

    public function pdfSummary(Request $request, Child $child)
    {
        $this->verifyOwnership($request, $child);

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

    public function pdfVaccinations(Request $request, Child $child)
    {
        $this->verifyOwnership($request, $child);

        $child->load(['vaccinations', 'patient.user']);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.child-vaccinations', compact('child', 'summary', 'today'));

        return $pdf->download('vaccination-record.pdf');
    }

    public function pdfGrowth(Request $request, Child $child)
    {
        $this->verifyOwnership($request, $child);

        $child->load(['childGrowthRecords', 'patient.user']);

        $summary = app(ChildHealthSummaryService::class)->forChild($child);
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('pdf.child-growth', compact('child', 'summary', 'today'));

        return $pdf->download('growth-report.pdf');
    }
}
