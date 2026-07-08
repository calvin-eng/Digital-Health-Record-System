<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vaccination Record</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; line-height: 1.4; color: #333; }
        .header { text-align: center; font-size: 14px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .section-title { font-size: 13px; font-weight: bold; margin-bottom: 6px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; font-size: 11px; }
        th { background: #f0f0f0; font-weight: bold; }
        .info-grid { margin-bottom: 16px; font-size: 11px; }
        .info-label { color: #666; }
        .footer { margin-top: 24px; font-size: 10px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 8px; }
        .badge-green { color: #15803d; }
        .badge-red { color: #dc2626; }
    </style>
</head>
<body>
    <div class="header">
        Jamhuri ya Muungano wa Tanzania — Wizara ya Afya — DHRS<br>
        <span style="font-size:12px;">Vaccination Record</span>
    </div>

    <div class="info-grid">
        <p><span class="info-label">Child Name:</span> {{ $child->name }} &nbsp;|&nbsp;
        <span class="info-label">DOB:</span> {{ $child->dob->format('d M Y') }} &nbsp;|&nbsp;
        <span class="info-label">Reg Number:</span> {{ $child->patient->reg_number }} &nbsp;|&nbsp;
        <span class="info-label">Parent:</span> {{ $child->patient->name }}</p>
    </div>

    <div class="section-title">Vaccination Progress: {{ $summary['vaccinations']['completion_percent'] }}%</div>
    <p>Total doses given: {{ $summary['vaccinations']['total_doses_given'] }} / {{ $summary['vaccinations']['total_doses_expected'] }}</p>

    @if(count($child->vaccinations))
    <table>
        <thead>
            <tr>
                <th>Vaccine</th>
                <th>Date Given</th>
                <th>Batch Number</th>
                <th>Next Due</th>
            </tr>
        </thead>
        <tbody>
            @foreach($child->vaccinations->sortByDesc('date_given') as $vax)
            <tr>
                <td>{{ $vax->vaccine_name }}</td>
                <td>{{ $vax->date_given->format('d M Y') }}</td>
                <td>{{ $vax->batch_number ?? '—' }}</td>
                <td>{{ $vax->next_due?->format('d M Y') ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No vaccination records found.</p>
    @endif

    <div class="section-title">Expected Schedule</div>
    <table>
        <thead><tr><th>Vaccine</th><th>Status</th><th>Doses</th></tr></thead>
        <tbody>
            @foreach($summary['vaccinations']['vaccines'] as $vax)
            <tr>
                <td>{{ $vax['vaccine_name'] }}</td>
                <td>
                    @if($vax['is_complete']) <span class="badge-green">Complete</span>
                    @elseif($vax['overdue']) <span class="badge-red">Overdue</span>
                    @else <span>Pending ({{ $vax['doses_pending'] }} dose{{ $vax['doses_pending'] > 1 ? 's' : '' }} remaining)</span>
                    @endif
                </td>
                <td>{{ $vax['doses_given'] }}/{{ $vax['doses_expected'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generated: {{ $today }} — Data accurate as of {{ $today }}
    </div>
</body>
</html>
