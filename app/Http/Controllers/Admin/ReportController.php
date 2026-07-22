<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\PatientsExport;
use App\Exports\VaccinationsExport;
use App\Exports\AppointmentsExport;
use App\Models\Patient;
use App\Models\Vaccination;
use App\Models\Appointment;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function exportPatientsPdf()
    {
        $patients = Patient::orderBy('created_at')->get();
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('admin.reports.pdf.patients', compact('patients', 'today'));

        return $pdf->download('patients.pdf');
    }

    public function exportVaccinationsPdf()
    {
        $vaccinations = Vaccination::with(['child.patient'])
            ->orderBy('date_given')
            ->get();
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('admin.reports.pdf.vaccinations', compact('vaccinations', 'today'));

        return $pdf->download('vaccinations.pdf');
    }

    public function exportAppointmentsPdf()
    {
        $appointments = Appointment::with(['patient', 'rchUser'])
            ->orderBy('scheduled_at')
            ->get();
        $today = now()->format('d M Y');

        $pdf = Pdf::loadView('admin.reports.pdf.appointments', compact('appointments', 'today'));

        return $pdf->download('appointments.pdf');
    }

    public function exportPatients()
    {
        return (new PatientsExport)->download();
    }

    public function exportVaccinations()
    {
        return (new VaccinationsExport)->download();
    }

    public function exportAppointments()
    {
        return (new AppointmentsExport)->download();
    }
}
