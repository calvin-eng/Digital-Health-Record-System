<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Growth Report</title>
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
        .nzuri { color: #15803d; font-weight: bold; }
        .hafifu { color: #d97706; font-weight: bold; }
        .mbaya { color: #dc2626; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        Jamhuri ya Muungano wa Tanzania — Wizara ya Afya — DHRS<br>
        <span style="font-size:12px;">Growth Monitoring Report</span>
    </div>

    <div class="info-grid">
        <p><span class="info-label">Child Name:</span> {{ $child->name }} &nbsp;|&nbsp;
        <span class="info-label">DOB:</span> {{ $child->dob->format('d M Y') }} &nbsp;|&nbsp;
        <span class="info-label">Reg Number:</span> {{ $child->patient->reg_number }} &nbsp;|&nbsp;
        <span class="info-label">Parent:</span> {{ $child->patient->name }}</p>
    </div>

    <div class="section-title">Growth Visits</div>
    <p>Total visits: {{ $summary['growth']['total_visits'] }}</p>

    @if(count($summary['growth']['weight_trend']))
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Weight (kg)</th>
                <th>Height (cm)</th>
                <th>Status</th>
                <th>Return Date</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach($child->childGrowthRecords->sortByDesc('visit_date') as $record)
            <tr>
                <td>{{ $record->visit_date->format('d M Y') }}</td>
                <td>{{ $record->weight_kg }}</td>
                <td>{{ $record->height_cm ?? '—' }}</td>
                <td class="{{ $record->growth_status }}">{{ strtoupper($record->growth_status) }}</td>
                <td>{{ $record->return_date?->format('d M Y') ?? '—' }}</td>
                <td>{{ $record->notes ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No growth records found.</p>
    @endif

    @if($summary['growth']['latest_visit'])
    <div class="section-title">Latest Assessment</div>
    <p>
        Date: {{ $summary['growth']['latest_visit']['date'] }}<br>
        Weight: {{ $summary['growth']['latest_visit']['weight'] }} kg<br>
        Status: <span class="{{ $summary['growth']['latest_visit']['status'] }}">{{ strtoupper($summary['growth']['latest_visit']['status']) }}</span>
    </p>
    @endif

    <div class="footer">
        Generated: {{ $today }} — Data accurate as of {{ $today }}
    </div>
</body>
</html>
