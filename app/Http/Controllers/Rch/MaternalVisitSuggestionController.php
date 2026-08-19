<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\MaternalVisitSuggestion;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\MaternalVisitSuggested;
use Illuminate\Http\Request;

class MaternalVisitSuggestionController extends Controller
{
    public function store(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'visit_type' => 'required|in:antenatal,postnatal',
            'suggested_date' => 'required|date|after_or_equal:today',
            'reason' => 'nullable|string|max:255',
        ]);

        $suggestion = MaternalVisitSuggestion::create([
            'patient_id' => $patient->id,
            'suggested_by' => auth()->id(),
            'visit_type' => $validated['visit_type'],
            'suggested_date' => $validated['suggested_date'],
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        // There is no single secretary assigned to a clinic, so the suggestion is
        // routed to all active secretaries (mirror of how clinic requests notify
        // all active RCH staff at submission time).
        $activeSecretaries = User::where('role', 'secretary')->where('is_active', true)->get();

        foreach ($activeSecretaries as $secretary) {
            $secretary->notify(new MaternalVisitSuggested($suggestion));
        }

        return redirect()->route('rch.patients.show', $patient)
            ->with('success', __('Next visit suggested for the secretary to review.'));
    }
}
