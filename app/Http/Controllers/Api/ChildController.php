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

    public function storeVaccination(Request $request, Child $child)
    {
        $validated = $request->validate([
            'vaccine_name' => 'required|string|max:255',
            'dose_number'  => 'required|integer|min:1',
            'date_given'   => 'required|date',
            'notes'        => 'nullable|string',
        ]);

        $validated['rch_user_id'] = auth()->id();

        $child->vaccinations()->create($validated);

        return response()->json(['message' => 'Vaccination recorded successfully'], 201);
    }

    public function storeGrowthRecord(Request $request, Child $child)
    {
        $validated = $request->validate([
            'visit_date'  => 'required|date|before_or_equal:today',
            'weight_kg'   => 'required|numeric|min:0.5|max:200',
            'height_cm'   => 'nullable|numeric|min:20|max:200',
            'status'      => 'required|in:nzuri,hafifu,mbaya',
            'return_date' => 'nullable|date|after_or_equal:visit_date',
            'notes'       => 'nullable|string|max:1000',
        ]);

        $validated['recorded_by'] = auth()->id();
        $validated['growth_status'] = $validated['status'];
        unset($validated['status']);

        $child->childGrowthRecords()->create($validated);

        return response()->json(['message' => 'Growth record saved successfully'], 201);
    }

    public function storeVitaminRecord(Request $request, Child $child)
    {
        $validated = $request->validate([
            'date_given' => 'required|date|before_or_equal:today',
            'month'      => 'required|integer|in:6,12,18,24,30,36,42,48,54',
        ]);

        $validated['recorded_by'] = auth()->id();
        $validated['given_date'] = $validated['date_given'];
        $validated['month_milestone'] = $validated['month'];
        $validated['dose_number'] = 1;
        unset($validated['date_given'], $validated['month']);

        $child->childVitaminRecords()->create($validated);

        return response()->json(['message' => 'Vitamin record saved successfully'], 201);
    }

    public function storeDewormingRecord(Request $request, Child $child)
    {
        $validated = $request->validate([
            'date_given' => 'required|date|before_or_equal:today',
            'month'      => 'required|integer|in:12,18,24,30,36,42,48,54',
            'drug_used'  => 'nullable|string|max:255',
        ]);

        $validated['recorded_by'] = auth()->id();
        $validated['given_date'] = $validated['date_given'];
        $validated['month_milestone'] = $validated['month'];
        unset($validated['date_given'], $validated['month']);

        $child->childDewormingRecords()->create($validated);

        return response()->json(['message' => 'Deworming record saved successfully'], 201);
    }
}
