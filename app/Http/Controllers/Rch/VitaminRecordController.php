<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ChildVitaminRecord;
use Illuminate\Http\Request;

class VitaminRecordController extends Controller
{
    public function store(Request $request, Child $child)
    {
        $validated = $request->validate([
            'given_date'      => 'required|date|before_or_equal:today',
            'month_milestone' => 'required|integer|in:6,12,18,24,30,36,42,48,54',
            'dose_number'     => 'nullable|integer|min:1',
        ]);

        $validated['recorded_by'] = auth()->id();
        $validated['dose_number'] ??= 1;

        $child->childVitaminRecords()->create($validated);

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record saved successfully'));
    }

    public function destroy(Child $child, ChildVitaminRecord $vitaminRecord)
    {
        $vitaminRecord->delete();

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record deleted successfully'));
    }
}
