<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = Activity::with('causer');

        if ($modelType = $request->get('model_type')) {
            $query->where('subject_type', $modelType);
        }

        if ($causerId = $request->get('causer_id')) {
            $query->where('causer_id', $causerId);
        }

        if ($dateFrom = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->latest()->paginate(15);

        $modelTypes = [
            'App\Models\Patient'         => 'Patient',
            'App\Models\MaternalRecord'  => 'Maternal Record',
            'App\Models\Vaccination'     => 'Vaccination',
            'App\Models\Appointment'     => 'Appointment',
            'App\Models\User'            => 'User',
        ];

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('admin.activity-logs.index', compact('logs', 'modelTypes', 'users'));
    }
}
