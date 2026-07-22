<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ChildGrowthRecord;
use Illuminate\Http\Request;

class GrowthRecordController extends Controller
{
    public function store(Request $request, Child $child)
    {
        $validated = $request->validate([
            'visit_date'    => 'required|date|before_or_equal:today',
            'weight_kg'     => 'required|numeric|min:0.5|max:200',
            'height_cm'     => 'nullable|numeric|min:20|max:200',
            'growth_status' => 'required|in:nzuri,hafifu,mbaya',
            'return_date'   => 'nullable|date|after_or_equal:visit_date',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $validated['recorded_by'] = auth()->id();

        $child->childGrowthRecords()->create($validated);

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record saved successfully'));
    }

    public function destroy(Child $child, ChildGrowthRecord $growthRecord)
    {
        $growthRecord->delete();

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record deleted successfully'));
    }
}
