<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MaternalVisitSuggestion;
use App\Notifications\MaternalVisitSuggestionOutcome;
use App\Services\BeemSmsService;
use Illuminate\Http\Request;

class MaternalVisitSuggestionController extends Controller
{
    public function index(Request $request)
    {
        $suggestions = MaternalVisitSuggestion::with(['patient', 'suggestedBy', 'reviewedBy'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->whereHas('patient', function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->q.'%');
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($query) => $query->where('status', $request->status))
            ->when(! $request->filled('status'), fn ($query) => $query->where('status', 'pending'))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('suggested_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('suggested_date', '<=', $request->date_to))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('secretary.visit-suggestions.index', compact('suggestions'));
    }

    public function approve(Request $request, MaternalVisitSuggestion $suggestion, BeemSmsService $beem)
    {
        abort_if(! $suggestion->isPending(), 409, 'This suggestion has already been actioned.');

        $validated = $request->validate([
            'scheduled_at' => 'required|date',
        ]);

        $visitSequence = $suggestion->visit_sequence;
        if (! $visitSequence) {
            $visitSequence = Appointment::where('patient_id', $suggestion->patient_id)
                ->where('type', $suggestion->visit_type)
                ->where('status', '!=', 'cancelled')
                ->count() + 1;
        }

        $appointment = Appointment::create([
            'patient_id' => $suggestion->patient_id,
            'created_by' => auth()->id(),
            'scheduled_at' => $validated['scheduled_at'],
            'type' => $suggestion->visit_type,
            'visit_sequence' => $visitSequence,
            'status' => 'confirmed',
            'notes' => $suggestion->reason ? 'Visit suggestion: '.$suggestion->reason : 'Visit suggestion',
        ]);

        $suggestion->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'resulting_appointment_id' => $appointment->id,
        ]);

        $beem->sendAppointmentCreated($appointment);

        if ($suggestion->suggestedBy) {
            $suggestion->suggestedBy->notify(new MaternalVisitSuggestionOutcome($suggestion, true));
        }

        return redirect()->route('secretary.visit-suggestions.index')
            ->with('success', __('Visit suggestion approved and appointment scheduled.'));
    }

    public function reject(Request $request, MaternalVisitSuggestion $suggestion)
    {
        abort_if(! $suggestion->isPending(), 409, 'This suggestion has already been actioned.');

        $suggestion->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
        ]);

        if ($suggestion->suggestedBy) {
            $suggestion->suggestedBy->notify(new MaternalVisitSuggestionOutcome($suggestion, false));
        }

        return redirect()->route('secretary.visit-suggestions.index')
            ->with('success', __('Visit suggestion rejected.'));
    }
}
