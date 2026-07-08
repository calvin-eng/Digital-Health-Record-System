<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use Illuminate\Http\Request;

class ParentPortalController extends Controller
{
    private function patientOrFail(Request $request)
    {
        $patient = $request->user()->patient;

        abort_if(!$patient, 404, 'No patient record linked to this account.');

        return $patient;
    }

    public function patient(Request $request)
    {
        $patient = $this->patientOrFail($request);

        return response()->json([
            'id'          => $patient->id,
            'reg_number'  => $patient->reg_number,
            'name'        => $patient->name,
            'dob'         => $patient->dob->toDateString(),
            'gender'      => $patient->gender,
            'phone'       => $patient->phone,
            'address'     => $patient->address,
        ]);
    }

    public function maternalRecords(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $records = $patient->maternalRecords()
            ->orderByDesc('visit_date')
            ->get()
            ->map(fn ($r) => [
                'id'              => $r->id,
                'visit_date'      => $r->visit_date->toDateString(),
                'visit_type'      => $r->visit_type,
                'gestation_weeks' => $r->gestation_weeks,
                'weight_kg'       => $r->weight_kg,
                'blood_pressure'  => $r->blood_pressure,
                'hemoglobin'      => $r->hemoglobin,
                'diagnosis'       => $r->diagnosis,
                'treatment'       => $r->treatment,
                'notes'           => $r->notes,
            ]);

        return response()->json($records);
    }

    public function children(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $children = $patient->children()
            ->with('vaccinations')
            ->get()
            ->map(fn ($c) => [
                'id'              => $c->id,
                'name'            => $c->name,
                'dob'             => $c->dob->toDateString(),
                'gender'          => $c->gender,
                'birth_weight_kg' => $c->birth_weight_kg,
                'age_months'      => $c->ageInMonths(),
                'vaccinations'    => $c->vaccinations->map(fn ($v) => [
                    'id'           => $v->id,
                    'vaccine_name' => $v->vaccine_name,
                    'date_given'   => $v->date_given->toDateString(),
                    'next_due'     => $v->next_due?->toDateString(),
                    'is_due'       => $v->isDue(),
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
                'id'           => $v->id,
                'vaccine_name' => $v->vaccine_name,
                'date_given'   => $v->date_given->toDateString(),
                'next_due'     => $v->next_due?->toDateString(),
                'batch_number' => $v->batch_number,
                'notes'        => $v->notes,
                'is_due'       => $v->isDue(),
            ])
        );
    }

    public function appointments(Request $request)
    {
        $patient = $this->patientOrFail($request);

        $appointments = $patient->appointments()
            ->with('rchUser')
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn ($a) => [
                'id'           => $a->id,
                'scheduled_at' => $a->scheduled_at->toDateTimeString(),
                'type'         => $a->type,
                'status'       => $a->status,
                'rch_staff'    => $a->rchUser?->name,
                'notes'        => $a->notes,
            ]);

        return response()->json($appointments);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->take(50)
            ->get()
            ->map(fn ($n) => [
                'id'         => $n->id,
                'type'       => $n->data['type'] ?? null,
                'message'    => $n->data['message'] ?? null,
                'read_at'    => $n->read_at?->toDateTimeString(),
                'created_at' => $n->created_at->toDateTimeString(),
            ]);

        return response()->json($notifications);
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return response()->json(['message' => 'Notifications marked as read.']);
    }
}