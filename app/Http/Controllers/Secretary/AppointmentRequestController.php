<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\AppointmentChangeRequest;
use App\Notifications\AppointmentChangeApproved;
use App\Notifications\AppointmentChangeOutcome;
use App\Services\BeemSmsService;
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

    public function approve(Request $request, AppointmentChangeRequest $changeRequest, BeemSmsService $beem)
    {
        abort_if(! $changeRequest->isPending(), 409, 'This request has already been actioned.');

        $appointment = $changeRequest->appointment;
        $validated = $request->validate([
            'scheduled_at' => 'nullable|date',
            'secretary_comment' => 'nullable|string|max:1000',
        ]);

        $originalScheduledAt = $appointment->scheduled_at?->copy();
        $isCancellation = $changeRequest->reason === 'cancel';
        $scheduledAt = $validated['scheduled_at'] ?? null;

        if (! $isCancellation && ! $scheduledAt && $changeRequest->requested_date) {
            $scheduledAt = $changeRequest->requested_date->toDateString().' '
                .($changeRequest->requested_time ?: '00:00:00');
        }

        $appointmentUpdates = [
            'status' => $isCancellation ? 'cancelled' : 'confirmed',
        ];

        if (! $isCancellation && $scheduledAt) {
            $appointmentUpdates['rescheduled_from'] = $originalScheduledAt;
            $appointmentUpdates['scheduled_at'] = $scheduledAt;
        }

        $appointment->update($appointmentUpdates);

        $changeRequest->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'secretary_comment' => $validated['secretary_comment'] ?? null,
        ]);

        if ($appointment->rchUser) {
            $appointment->rchUser->notify(new AppointmentChangeApproved($appointment));
        }

        if ($appointment->patient?->user) {
            $appointment->patient->user->notify(new AppointmentChangeOutcome($changeRequest, true));
        }

        $beem->sendAppointmentChangeOutcome($changeRequest, true, $originalScheduledAt);

        return redirect()->route('secretary.appointment-requests.index')
            ->with('success', 'Change request approved and appointment rescheduled.');
    }

    public function reject(Request $request, AppointmentChangeRequest $changeRequest, BeemSmsService $beem)
    {
        abort_if(! $changeRequest->isPending(), 409, 'This request has already been actioned.');

        $validated = $request->validate([
            'secretary_comment' => 'nullable|string|max:1000',
        ]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'secretary_comment' => $validated['secretary_comment'] ?? null,
        ]);

        if ($changeRequest->appointment->patient?->user) {
            $changeRequest->appointment->patient->user->notify(new AppointmentChangeOutcome($changeRequest, false));
        }

        $beem->sendAppointmentChangeOutcome($changeRequest, false);

        return redirect()->route('secretary.appointment-requests.index')
            ->with('success', 'Change request rejected.');
    }
}
