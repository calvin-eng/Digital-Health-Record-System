<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $appointments = Appointment::with(['patient', 'rchUser'])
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

        return view('secretary.appointments.index', compact('appointments'));
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['patient', 'rchUser', 'createdBy']);
        return view('secretary.appointments.show', compact('appointment'));
    }

    public function create()
    {
        $patients = Patient::orderBy('name')->get();
        $rchStaff = User::where('role', 'rch')->orderBy('name')->get();
        return view('secretary.appointments.create', compact('patients', 'rchStaff'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'rch_user_id'  => 'nullable|exists:users,id',
            'scheduled_at' => 'required|date|after:now',
            'type'         => 'required|in:antenatal,postnatal,vaccination,general',
            'notes'        => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['status'] = 'pending';

        Appointment::create($validated);

        return redirect()->route('secretary.appointments.index')
            ->with('success', 'Appointment booked successfully.');
    }

    public function edit(Appointment $appointment)
    {
        $patients = Patient::orderBy('name')->get();
        $rchStaff = User::where('role', 'rch')->orderBy('name')->get();
        return view('secretary.appointments.edit', compact('appointment', 'patients', 'rchStaff'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id'   => 'required|exists:patients,id',
            'rch_user_id'  => 'nullable|exists:users,id',
            'scheduled_at' => 'required|date',
            'type'         => 'required|in:antenatal,postnatal,vaccination,general',
            'status'       => 'required|in:pending,confirmed,completed,cancelled',
            'notes'        => 'nullable|string',
        ]);

        $appointment->update($validated);

        return redirect()->route('secretary.appointments.index')
            ->with('success', 'Appointment updated.');
    }

    public function destroy(Appointment $appointment)
    {
        $appointment->delete();
        return redirect()->route('secretary.appointments.index')
            ->with('success', 'Appointment cancelled and removed.');
    }
}