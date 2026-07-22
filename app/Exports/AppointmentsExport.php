<?php

namespace App\Exports;

use App\Models\Appointment;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppointmentsExport
{
    public function headings(): array
    {
        return ['Patient Name', 'Scheduled Date', 'Status', 'RCH Staff'];
    }

    public function collection(): array
    {
        return Appointment::with(['patient', 'rchUser'])
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn(Appointment $a) => [
                $a->patient?->name ?? '—',
                $a->scheduled_at->format('Y-m-d H:i'),
                ucfirst($a->status),
                $a->rchUser?->name ?? '—',
            ])
            ->toArray();
    }

    public function download(): StreamedResponse
    {
        $response = new StreamedResponse(function () {
            $writer = new Writer();
            $writer->openToBrowser('php://output');
            $writer->addRow(Row::fromValues($this->headings()));
            foreach ($this->collection() as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="appointments.xlsx"');
        return $response;
    }
}
