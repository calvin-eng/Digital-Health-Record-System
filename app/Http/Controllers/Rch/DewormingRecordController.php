<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ChildDewormingRecord;
use Illuminate\Http\Request;

class DewormingRecordController extends Controller
{
    public function store(Request $request, Child $child)
    {
        $validated = $request->validate([
            'given_date'      => 'required|date|before_or_equal:today',
            'month_milestone' => 'required|integer|in:12,18,24,30,36,42,48,54',
            'drug_used'       => 'nullable|string|max:255',
        ]);

        $validated['recorded_by'] = auth()->id();

        $child->childDewormingRecords()->create($validated);

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record saved successfully'));
    }

    public function destroy(Child $child, ChildDewormingRecord $dewormingRecord)
    {
        $dewormingRecord->delete();

        return redirect()->route('rch.children.show', $child)
            ->with('success', __('Record deleted successfully'));
    }
}
