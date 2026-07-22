<?php

namespace App\Exports;

use App\Models\Patient;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientsExport
{
    public function headings(): array
    {
        return ['Reg Number', 'Name', 'Date of Birth', 'Registration Date'];
    }

    public function collection(): array
    {
        return Patient::orderBy('created_at')
            ->get()
            ->map(fn(Patient $p) => [
                $p->reg_number,
                $p->name,
                $p->dob->format('Y-m-d'),
                $p->created_at->format('Y-m-d'),
            ])
            ->toArray();
    }

    public function download(): StreamedResponse
    {
        $writer = new Writer();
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
        $response->headers->set('Content-Disposition', 'attachment; filename="patients.xlsx"');
        return $response;
    }
}
