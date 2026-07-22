<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Records</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; line-height: 1.4; color: #333; }
        .header { text-align: center; font-size: 14px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; font-size: 10px; }
        th { background: #f0f0f0; font-weight: bold; }
        .footer { margin-top: 24px; font-size: 10px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        Jamhuri ya Muungano wa Tanzania — Wizara ya Afya — DHRS<br>
        <span style="font-size:12px;">Patient Records Report</span>
    </div>

    <p>Total patients: {{ $patients->count() }} &mdash; Generated: {{ $today }}</p>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Reg Number</th>
                <th>Name</th>
                <th>Date of Birth</th>
                <th>Phone</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>
            @foreach($patients as $i => $p)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $p->reg_number }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->dob->format('d M Y') }}</td>
                <td>{{ $p->phone ?? '—' }}</td>
                <td>{{ $p->created_at->format('d M Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Data accurate as of {{ $today }}</div>
</body>
</html>
