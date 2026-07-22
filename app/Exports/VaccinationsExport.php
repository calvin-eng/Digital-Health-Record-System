<?php

namespace App\Exports;

use App\Models\Vaccination;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VaccinationsExport
{
    public function headings(): array
    {
        return ['Child Name', 'Vaccine Name', 'Date Given', 'Due Date', 'Status'];
    }

    public function collection(): array
    {
        return Vaccination::with('child')
            ->orderBy('date_given')
            ->get()
            ->map(fn(Vaccination $v) => [
                $v->child?->name ?? '—',
                $v->vaccine_name,
                $v->date_given->format('Y-m-d'),
                $v->next_due?->format('Y-m-d') ?? '—',
                $v->isDue() ? 'Overdue' : ($v->next_due ? 'Upcoming' : 'Completed'),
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
        $response->headers->set('Content-Disposition', 'attachment; filename="vaccinations.xlsx"');
        return $response;
    }
}
