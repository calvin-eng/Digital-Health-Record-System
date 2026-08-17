<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\AppointmentChangeRequest;
use App\Notifications\AppointmentChangeApproved;
use App\Notifications\AppointmentChangeOutcome;
use Illuminate\Http\Request;

class AppointmentRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = AppointmentChangeRequest::with(['appointment.patient', 'requestedBy'])
            ->when($request->filled('q'), fn ($query) => $query->whereHas('appointment.patient', function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->q.'%');
            }))
            ->when($request->filled('status') && $request->status !== 'all', fn ($query) => $query->where('status', $request->status))
            ->when(! $request->filled('status'), fn ($query) => $query->where('status', 'pending'))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('requested_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('requested_date', '<=', $request->date_to))
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('secretary.appointment-requests.index', compact('requests'));
    }

    public function approve(AppointmentChangeRequest $changeRequest)
    {
        abort_if(! $changeRequest->isPending(), 409, 'This request has already been actioned.');

        $appointment = $changeRequest->appointment;

        $appointment->update([
            'rescheduled_from' => $appointment->scheduled_at,
            'scheduled_at' => $changeRequest->requested_date,
        ]);

        $changeRequest->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
        ]);

        if (in_array($appointment->type, ['vaccination', 'antenatal', 'postnatal'], true) && $appointment->rchUser) {
            $appointment->rchUser->notify(new AppointmentChangeApproved($appointment));
        }

        if ($appointment->patient?->user) {
            $appointment->patient->user->notify(new AppointmentChangeOutcome($changeRequest, true));
        }

        return redirect()->route('secretary.appointment-requests.index')
            ->with('success', 'Change request approved and appointment rescheduled.');
    }

    public function reject(AppointmentChangeRequest $changeRequest)
    {
        abort_if(! $changeRequest->isPending(), 409, 'This request has already been actioned.');

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
        ]);

        if ($changeRequest->appointment->patient?->user) {
            $changeRequest->appointment->patient->user->notify(new AppointmentChangeOutcome($changeRequest, false));
        }

        return redirect()->route('secretary.appointment-requests.index')
            ->with('success', 'Change request rejected.');
    }
}
