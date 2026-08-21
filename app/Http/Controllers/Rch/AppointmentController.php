<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\MaternalVisitSuggestion;
use App\Models\User;
use App\Notifications\MaternalVisitSuggested;
use App\Services\BeemSmsService;
use App\Services\MaternalProgressService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $appointments = Appointment::with(['patient'])
            ->where(fn ($query) => $query
                ->where('rch_user_id', auth()->id())
                ->orWhereNull('rch_user_id'))
            ->when($request->filled('patient'), function ($query) use ($request) {
                $query->whereHas('patient', function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->patient.'%');
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('scheduled_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('scheduled_at', '<=', $request->date_to))
            ->orderBy('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        $nextVisitOptions = $appointments->getCollection()->mapWithKeys(
            fn (Appointment $appointment) => [
                $appointment->id => in_array($appointment->type, ['antenatal', 'postnatal'], true)
                    ? app(MaternalProgressService::class)->nextVisitOptions(
                        $appointment->patient,
                        $appointment->type,
                        $appointment->type === 'postnatal' ? $this->visitSequence($appointment) : null
                    )
                    : [],
            ]
        );

        return view('rch.appointments.index', compact('appointments', 'nextVisitOptions'));
    }

    public function update(Request $request, Appointment $appointment, BeemSmsService $beem)
    {
        abort_unless(
            $appointment->rch_user_id === auth()->id() || $appointment->rch_user_id === null,
            403
        );

        $currentSequence = (int) ($appointment->visit_sequence ?: 1);
        $nextVisitOptions = in_array($appointment->type, ['antenatal', 'postnatal'], true)
            ? app(MaternalProgressService::class)->nextVisitOptions(
                $appointment->patient,
                $appointment->type,
                $appointment->type === 'postnatal' ? $currentSequence : null
            )
            : [];

        $rules = [
            'status' => 'required|in:completed',
        ];

        if ($nextVisitOptions !== []) {
            $rules['next_visit_interval'] = [
                'required',
                Rule::in(collect($nextVisitOptions)->pluck('value')->all()),
            ];
        }

        $validated = $request->validate($rules);

        abort_if(! $appointment->isArrived(), 409, __('Only arrived appointments can be completed.'));

        $appointmentUpdates = ['status' => $validated['status']];
        if (in_array($appointment->type, ['antenatal', 'postnatal'], true)) {
            $appointmentUpdates['visit_sequence'] = $currentSequence;
        }
        $appointment->update($appointmentUpdates);

        $selectedOption = collect($nextVisitOptions)
            ->firstWhere('value', $validated['next_visit_interval'] ?? null);

        if ($selectedOption) {
            $suggestion = MaternalVisitSuggestion::create([
                'patient_id' => $appointment->patient_id,
                'suggested_by' => auth()->id(),
                'visit_type' => $appointment->type,
                'suggested_date' => $selectedOption['date']->toDateString(),
                'reason' => __('Next visit requested after appointment completion'),
                'next_visit_interval' => $selectedOption['value'],
                'visit_sequence' => $selectedOption['sequence'],
                'source_appointment_id' => $appointment->id,
                'status' => 'pending',
            ]);

            User::where('role', 'secretary')
                ->where('is_active', true)
                ->get()
                ->each(fn (User $secretary) => $secretary->notify(new MaternalVisitSuggested($suggestion)));
        }

        if (in_array($appointment->type, ['antenatal', 'postnatal'], true)
            && app(MaternalProgressService::class)->isFinalVisit($appointment->patient, $appointment->type, $currentSequence)) {
            $beem->sendMaternalCareCompleted($appointment);
        }

        return redirect()->route('rch.appointments.index')
            ->with('success', __('Appointment completed successfully'));
    }

}
