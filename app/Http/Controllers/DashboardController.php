<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use App\Models\Appointment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return match($user->role) {
            'admin'     => redirect()->route('admin.dashboard'),
            'rch'       => redirect()->route('rch.dashboard'),
            'secretary' => redirect()->route('secretary.dashboard'),
            'parent'    => redirect()->route('parent.dashboard'),
            default     => abort(403),
        };
    }

    public function admin()
    {
        $totalPatients = Patient::count();
        $activeStaff = User::whereIn('role', ['rch', 'secretary'])
            ->where('is_active', true)
            ->count();
        $todayAppointments = Appointment::whereDate('scheduled_at', today())->count();
        $recentRegistrations = Patient::where('created_at', '>=', now()->subDays(7))->count();

        return view('dashboards.admin', compact(
            'totalPatients', 'activeStaff', 'todayAppointments', 'recentRegistrations'
        ));
    }

    public function rch()
    {
        return view('dashboards.rch');
    }

    public function secretary()
    {
        return view('dashboards.secretary');
    }

    public function parent()
    {
        return view('dashboards.parent');
    }
}