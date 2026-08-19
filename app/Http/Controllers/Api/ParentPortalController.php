<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\AppointmentRequest;
use App\Models\Child;
use App\Models\MaternalVisitSuggestion;
use App\Models\User;
use App\Notifications\NewAppointmentRequest;
use App\Services\ChildHealthSummaryService;
use App\Services\MaternalProgressService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ParentPortalController extends Controller
{
    private function patientOrFail(Request $request)
    {
        $patient = $request->user()->patient;

        abort_if(! $patient, 404, 'No patient record linked to this account.');

        return $patient;
    }

    public function patient(Request $request)
    {
        $patient = $this->patientOrFail($request);

        return response()->json([
            'id' => $patient->id,
            'reg_number' => $patient->reg_number,
            'name' => $patient->name,
            'dob' => $patient->dob->toDateString(),
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'patient_category' => $patient->patient_category,
        ]);
    }

    public function maternalRecords(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $records = $patient->maternalRecords()
            ->orderByDesc('visit_date')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'visit_date' => $r->visit_date->toDateString(),
                'visit_type' => $r->visit_type,
                'gestation_weeks' => $r->gestation_weeks,
                'weight_kg' => $r->weight_kg,
                'blood_pressure' => $r->blood_pressure,
                'hemoglobin' => $r->hemoglobin,
                'diagnosis' => $r->diagnosis,
                'treatment' => $r->treatment,
                'notes' => $r->notes,
            ]);

        return response()->json($records);
    }

    /**
     * Maternal visit progress + the parent's next visit, for the "My
     * Pregnancy/Postnatal Progress" card in the mobile app.
     *
     * next_visit distinguishes a real booking from a schedule estimate:
     *   - confirmed: an approved MaternalVisitSuggestion produced an actual
     *     appointment whose scheduled date is today or later. The suggested
     *     (approved) date wins over a schedule-based guess so a parent never
     *     sees an estimate presented as a booking.
     *   - estimate: no such appointment exists, so the clinic's maternal
     *     schedule suggests the likely next visit date.
     *   - null: neither is available (schedule exhausted / no child anchor).
     */
    public function maternalProgress(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $progress = app(MaternalProgressService::class)->forPatient($patient);

        $nextVisit = $this->confirmedNextVisit($patient)
            ?? $this->estimatedNextVisit($patient);

        return response()->json($progress + ['next_visit' => $nextVisit]);
    }

    private function confirmedNextVisit($patient): ?array
    {
        $suggestion = MaternalVisitSuggestion::query()
            ->where('patient_id', $patient->id)
            ->where('status', 'approved')
            ->whereNotNull('resulting_appointment_id')
            ->with('resultingAppointment')
            ->latest()
            ->first();

        $appointment = $suggestion?->resultingAppointment;

        if (! $appointment || $appointment->isCancelled() || $appointment->isCompleted()) {
            return null;
        }

        if (! $appointment->scheduled_at->startOfDay()->gte(now()->startOfDay())) {
            return null;
        }

        return [
            'date' => $appointment->scheduled_at->toDateString(),
            'is_confirmed' => true,
            'appointment_id' => $appointment->id,
        ];
    }

    private function estimatedNextVisit($patient): ?array
    {
        $estimated = app(MaternalProgressService::class)->computeNextVisitDate($patient);

        if (! $estimated) {
            return null;
        }

        return [
            'date' => $estimated->toDateString(),
            'is_confirmed' => false,
            'appointment_id' => null,
        ];
    }

    public function children(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $summaryService = app(ChildHealthSummaryService::class);

        $children = $patient->children()
            ->with(['vaccinations', 'childGrowthRecords', 'childVitaminRecords', 'childDewormingRecords'])
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'dob' => $c->dob->toDateString(),
                'gender' => $c->gender,
                'birth_weight_kg' => $c->birth_weight_kg,
                'age_months' => $c->ageInMonths(),
                'progress_percent' => $summaryService->overallProgressPercent($c),
                'vaccinations' => $c->vaccinations->map(fn ($v) => [
                    'id' => $v->id,
                    'vaccine_name' => $v->vaccine_name,
                    'date_given' => $v->date_given->toDateString(),
                    'next_due' => $v->next_due?->toDateString(),
                    'is_due' => $v->isDue(),
                ]),
            ]);

        return response()->json($children);
    }

    public function vaccinations(Request $request, Child $child)
    {
        $patient = $this->patientOrFail($request);

        abort_if($child->patient_id !== $patient->id, 403);

        return response()->json(
            $child->vaccinations->map(fn ($v) => [
                'id' => $v->id,
                'vaccine_name' => $v->vaccine_name,
                'date_given' => $v->date_given->toDateString(),
                'next_due' => $v->next_due?->toDateString(),
                'batch_number' => $v->batch_number,
                'notes' => $v->notes,
                'is_due' => $v->isDue(),
            ])
        );
    }

    public function appointments(Request $request)
    {
        $patient = $this->patientOrFail($request);
        $appointments = $patient->appointments()
            ->with(['rchUser', 'changeRequests'])
            ->orderBy('scheduled_at')
            ->get()
            ->map(function ($a) {
                $latest = $a->changeRequests->sortByDesc('created_at')->first();

                return [
                    'id' => $a->id,
                    'scheduled_at' => $a->scheduled_at->toDateTimeString(),
                    'type' => $a->type,
                    'status' => $a->status,
                    'rch_staff' => $a->rchUser?->name,
                    'notes' => $a->notes,
                    'latest_change_request' => $latest ? [
                        'status' => $latest->status,
                        'reason' => $latest->reason,
                        'custom_reason' => $latest->custom_reason,
                        'requested_date' => $latest->requested_date?->toDateString(),
                    ] : null,
                ];
            });

        return response()->json($appointments);
    }

    public function requestChange(Request $request, Appointment $appointment)
    {
        $patient = $this->patientOrFail($request);

        abort_if($appointment->patient_id !== $patient->id, 403);

        $validated = $request->validate([
            'reason' => 'required|in:cancel,reschedule_conflict,reschedule_distance,other',
            'custom_reason' => 'nullable|string|max:500|required_if:reason,other',
            'requested_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
                // Matches the app: the date picker is shown only for reschedule reasons.
                Rule::requiredIf(
                    in_array($request->input('reason'), ['reschedule_conflict', 'reschedule_distance'], true)
                ),
            ],
        ]);

        $pendingExists = AppointmentChangeRequest::where('appointment_id', $appointment->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendingExists) {
            return response()->json([
                'message' => 'You already have a pending change request for this appointment.',
            ], 422);
        }

        $changeRequest = AppointmentChangeRequest::create([
            'appointment_id' => $appointment->id,
            'requested_by' => $request->user()->id,
            'reason' => $validated['reason'],
            'custom_reason' => $validated['custom_reason'] ?? null,
            'requested_date' => $validated['requested_date'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Change request submitted.',
            'request' => [
                'id' => $changeRequest->id,
                'appointment_id' => $changeRequest->appointment_id,
                'reason' => $changeRequest->reason,
                'custom_reason' => $changeRequest->custom_reason,
                'requested_date' => $changeRequest->requested_date?->toDateString(),
                'status' => $changeRequest->status,
            ],
        ], 201);
    }

    public function storeAppointmentRequest(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $validated = $request->validate([
            'symptom' => 'required|in:fever,cough,rash,diarrhea,feeding_difficulty,other',
            'custom_symptom' => 'nullable|string|max:500|required_if:symptom,other',
            'preferred_date' => 'required|date|after_or_equal:today',
        ]);

        $appointmentRequest = AppointmentRequest::create([
            'patient_id' => $patient->id,
            'requested_by' => $request->user()->id,
            'symptom' => $validated['symptom'],
            'custom_symptom' => $validated['custom_symptom'] ?? null,
            'preferred_date' => $validated['preferred_date'],
            'status' => 'pending',
        ]);

        // There is no single RCH assigned to a patient, so the request is routed to
        // all active RCH staff at submission time (unlike reschedules, which inform
        // only the appointment's assigned RCH once a secretary approves them).
        $activeRch = User::where('role', 'rch')->where('is_active', true)->get();
        foreach ($activeRch as $rch) {
            $rch->notify(new NewAppointmentRequest($appointmentRequest));
        }

        return response()->json([
            'message' => 'Clinic visit request submitted.',
            'request' => [
                'id' => $appointmentRequest->id,
                'symptom' => $appointmentRequest->symptom,
                'custom_symptom' => $appointmentRequest->custom_symptom,
                'preferred_date' => $appointmentRequest->preferred_date->toDateString(),
                'status' => $appointmentRequest->status,
            ],
        ], 201);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->take(50)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->data['type'] ?? null,
                'message' => $n->data['message'] ?? null,
                'read_at' => $n->read_at?->toDateTimeString(),
                'created_at' => $n->created_at->toDateTimeString(),
            ]);

        return response()->json($notifications);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Notifications marked as read.']);
    }

    /**
     * Parent attendance badge.
     *
     * Missed appointments are derived from the schedule: any confirmed
     * appointment whose scheduled_at has passed but was never completed.
     * Pending/upcoming appointments are excluded entirely.
     *
     * attendance_rate = completed / (completed + missed) * 100
     * Tier: Gold >= 90, Silver 70-89, Bronze < 70.
     * Stars: round(attendance_rate / 20), capped at 5.
     */
    public function badge(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $completed = (int) $patient->appointments()
            ->where('status', 'completed')
            ->count();

        $missed = (int) $patient->appointments()
            ->where('status', 'confirmed')
            ->where('scheduled_at', '<', now())
            ->count();

        $attendanceRate = ($completed + $missed) > 0
            ? (int) round(($completed / ($completed + $missed)) * 100)
            : 0;

        $tier = match (true) {
            $attendanceRate >= 90 => 'gold',
            $attendanceRate >= 70 => 'silver',
            default => 'bronze',
        };

        $stars = min(5, (int) round($attendanceRate / 20));

        return response()->json([
            'tier' => $tier,
            'stars' => $stars,
            'attendance_rate' => $attendanceRate,
            'completed' => $completed,
            'missed' => $missed,
        ]);
    }
}
