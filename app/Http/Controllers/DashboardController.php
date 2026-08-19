<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentChangeRequest;
use App\Models\Child;
use App\Models\MaternalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\ChildHealthSummaryService;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'rch' => redirect()->route('rch.dashboard'),
            'secretary' => redirect()->route('secretary.dashboard'),
            'parent' => redirect()->route('parent.dashboard'),
            default => abort(403),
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
        $childrenRegistered = Child::count();
        $activeMaternalCases = MaternalRecord::query()
            ->where('visit_type', 'antenatal')
            ->distinct()
            ->count('patient_id');

        $recentActivity = Activity::with('causer')
            ->latest()
            ->limit(10)
            ->get();

        $staffByRole = User::whereIn('role', ['rch', 'secretary'])
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $overdueVaccinations = Vaccination::whereNotNull('next_due')
            ->where('next_due', '<', now())
            ->count();
        $pendingAppointments = Appointment::where('status', 'pending')->count();
        $pendingChangeRequests = AppointmentChangeRequest::where('status', 'pending')->count();

        return view('dashboards.admin', compact(
            'totalPatients',
            'activeStaff',
            'todayAppointments',
            'recentRegistrations',
            'childrenRegistered',
            'activeMaternalCases',
            'recentActivity',
            'staffByRole',
            'overdueVaccinations',
            'pendingAppointments',
            'pendingChangeRequests'
        ));
    }

    public function rch()
    {
        $totalPatients = Patient::count();
        $todayAppointments = Appointment::whereDate('scheduled_at', today())->count();
        $pendingAppointments = Appointment::where('status', 'pending')->count();
        $activeMaternalCases = MaternalRecord::query()
            ->where('visit_type', 'antenatal')
            ->distinct()
            ->count('patient_id');
        $childrenRegistered = Child::count();

        $todayWorklist = Appointment::with('patient')
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->get();

        $recentPatients = Patient::latest()
            ->limit(3)
            ->get();

        $overdueVaccinations = Vaccination::with(['child.patient'])
            ->whereNotNull('next_due')
            ->where('next_due', '<', now())
            ->orderBy('next_due')
            ->limit(5)
            ->get();

        $missedAppointments = Appointment::with('patient')
            ->where('status', 'confirmed')
            ->where('scheduled_at', '<', now())
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        return view('dashboards.rch', compact(
            'totalPatients',
            'todayAppointments',
            'pendingAppointments',
            'activeMaternalCases',
            'childrenRegistered',
            'todayWorklist',
            'recentPatients',
            'overdueVaccinations',
            'missedAppointments'
        ));
    }

    public function secretary()
    {
        $totalPatients = Patient::count();
        $todayAppointments = Appointment::whereDate('scheduled_at', today())->count();
        $pendingChangeRequests = AppointmentChangeRequest::where('status', 'pending')->count();
        $newRegistrationsToday = Patient::whereDate('created_at', today())->count();
        $pendingAppointments = Appointment::where('status', 'pending')->count();

        $todayWorklist = Appointment::with('patient')
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->get();

        $recentRegistrations = Patient::latest()
            ->limit(5)
            ->get();

        $pendingRequests = AppointmentChangeRequest::with(['appointment.patient', 'requestedBy'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $clinicDue = app(ChildHealthSummaryService::class)->childrenDueForClinic();
        $clinicDueCount = count($clinicDue);
        $clinicOverdueCount = collect($clinicDue)->where('overdue', true)->count();

        return view('dashboards.secretary', compact(
            'totalPatients',
            'todayAppointments',
            'pendingChangeRequests',
            'newRegistrationsToday',
            'pendingAppointments',
            'todayWorklist',
            'recentRegistrations',
            'pendingRequests',
            'clinicDueCount',
            'clinicOverdueCount'
        ));
    }

    public function parent()
    {
        return view('dashboards.parent');
    }
}
