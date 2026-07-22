<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Vaccination Records</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; line-height: 1.4; color: #333; }
        .header { text-align: center; font-size: 14px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; font-size: 10px; }
        th { background: #f0f0f0; font-weight: bold; }
        .badge-green { color: #15803d; }
        .badge-red { color: #dc2626; }
        .footer { margin-top: 24px; font-size: 10px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        Jamhuri ya Muungano wa Tanzania — Wizara ya Afya — DHRS<br>
        <span style="font-size:12px;">Vaccination Records Report</span>
    </div>

    <p>Total vaccinations: {{ $vaccinations->count() }} &mdash; Generated: {{ $today }}</p>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Child Name</th>
                <th>Reg Number</th>
                <th>Vaccine</th>
                <th>Date Given</th>
                <th>Next Due</th>
                <th>Batch</th>
            </tr>
        </thead>
        <tbody>
            @foreach($vaccinations as $i => $v)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $v->child?->name ?? '—' }}</td>
                <td>{{ $v->child?->patient?->reg_number ?? '—' }}</td>
                <td>{{ $v->vaccine_name }}</td>
                <td>{{ $v->date_given->format('d M Y') }}</td>
                <td>{{ $v->next_due?->format('d M Y') ?? '—' }}</td>
                <td>{{ $v->batch_number ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Data accurate as of {{ $today }}</div>
</body>
</html>
