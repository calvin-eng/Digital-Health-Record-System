<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index()
    {
        $appointments = Appointment::with(['patient'])
            ->where('rch_user_id', auth()->id())
            ->orWhereNull('rch_user_id')
            ->orderBy('scheduled_at')
            ->paginate(15);
        return view('rch.appointments.index', compact('appointments'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $appointment->update($validated);

        return redirect()->route('rch.appointments.index')
            ->with('success', __('Appointment booked successfully'));
    }
}