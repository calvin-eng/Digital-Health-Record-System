<?php

namespace App\Http\Controllers\Rch;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\MaternalProgressService;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function __construct(private MaternalProgressService $maternalProgress) {}

    public function index(Request $request)
    {
        $patients = Patient::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%'.$request->q.'%')
                        ->orWhere('reg_number', 'like', '%'.$request->q.'%');
                });
            })
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('rch.patients.index', compact('patients'));
    }

    public function show(Patient $patient)
    {
        $patient->load([
            'children.vaccinations',
            'maternalRecords.rchUser',
            'appointments',
        ]);
        $progress = $this->maternalProgress->forPatient($patient);
        $nextVisitDate = $this->maternalProgress->computeNextVisitDate($patient);

        return view('rch.patients.show', compact('patient', 'progress', 'nextVisitDate'));
    }
}
