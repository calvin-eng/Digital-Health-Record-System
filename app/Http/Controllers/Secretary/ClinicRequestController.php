<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Notifications\AppointmentRequestOutcome;
use App\Services\BeemSmsService;
use Illuminate\Http\Request;

class ClinicRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = AppointmentRequest::with(['patient', 'reviewedBy'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->whereHas('patient', function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->q.'%');
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($query) => $query->where('status', $request->status))
            ->when(! $request->filled('status'), fn ($query) => $query->where('status', 'pending'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('secretary.clinic-requests.index', compact('requests'));
    }

    public function approve(Request $request, AppointmentRequest $appointmentRequest, BeemSmsService $beem)
    {
        abort_if(! $appointmentRequest->isPending(), 409, 'This request has already been actioned.');

        $validated = $request->validate([
            'scheduled_at' => 'required|date',
            'secretary_comment' => 'nullable|string|max:1000',
        ]);

        $symptom = $appointmentRequest->symptom === 'other'
            ? $appointmentRequest->custom_symptom
            : ucfirst(str_replace('_', ' ', $appointmentRequest->symptom));

        $notes = 'Clinic request: '.$symptom;
        $appointment = Appointment::create([
            'patient_id' => $appointmentRequest->patient_id,
            'created_by' => auth()->id(),
            'scheduled_at' => $validated['scheduled_at'],
            'type' => 'consultation',
            'status' => 'confirmed',
            'notes' => $notes,
            'notes_en' => 'Clinic request: '.$symptom,
            'notes_sw' => 'Ombi la kliniki: '.$symptom,
        ]);

        $appointmentRequest->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'resulting_appointment_id' => $appointment->id,
            'secretary_comment' => $validated['secretary_comment'] ?? null,
        ]);

        $beem->sendAppointmentCreated($appointment);
        $beem->sendAppointmentRequestOutcome($appointmentRequest, true);

        if ($appointmentRequest->patient?->user) {
            $appointmentRequest->patient->user->notify(new AppointmentRequestOutcome($appointmentRequest, true));
        }

        return redirect()->route('secretary.clinic-requests.index')
            ->with('success', 'Clinic request approved and appointment scheduled.');
    }

    public function reject(Request $request, AppointmentRequest $appointmentRequest, BeemSmsService $beem)
    {
        abort_if(! $appointmentRequest->isPending(), 409, 'This request has already been actioned.');

        $validated = $request->validate([
            'secretary_comment' => 'nullable|string|max:1000',
        ]);

        $appointmentRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'secretary_comment' => $validated['secretary_comment'] ?? null,
        ]);

        if ($appointmentRequest->patient?->user) {
            $appointmentRequest->patient->user->notify(new AppointmentRequestOutcome($appointmentRequest, false));
        }

        $beem->sendAppointmentRequestOutcome($appointmentRequest, false);

        return redirect()->route('secretary.clinic-requests.index')
            ->with('success', 'Clinic request rejected.');
    }
}
