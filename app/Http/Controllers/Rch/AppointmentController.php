<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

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