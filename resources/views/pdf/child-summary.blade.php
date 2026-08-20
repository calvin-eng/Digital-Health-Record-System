<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Child Health Summary</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; line-height: 1.4; color: #333; }
        .header { text-align: center; font-size: 14px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .section { margin-bottom: 16px; }
        .section-title { font-size: 13px; font-weight: bold; margin-bottom: 6px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; font-size: 11px; }
        th { background: #f0f0f0; font-weight: bold; }
        .info-grid { display: flex; flex-wrap: wrap; margin-bottom: 16px; }
        .info-item { width: 33%; margin-bottom: 4px; font-size: 11px; }
        .info-label { color: #666; }
        .footer { margin-top: 24px; font-size: 10px; color: #888; text-align: center; border-top: 1px solid #ccc; padding-top: 8px; }
        .badge-green { color: #15803d; font-weight: bold; }
        .badge-red { color: #dc2626; font-weight: bold; }
        .badge-amber { color: #d97706; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        Jamhuri ya Muungano wa Tanzania — Wizara ya Afya — DHRS<br>
        <span style="font-size:12px;">Child Health Summary</span>
    </div>

    <div class="info-grid">
        <div class="info-item"><span class="info-label">Child Name:</span> {{ $child->name }}</div>
        <div class="info-item"><span class="info-label">DOB:</span> {{ $child->dob->format('d M Y') }}</div>
        <div class="info-item"><span class="info-label">{{ __('Gender') }}:</span> {{ __('patients.' . $child->gender) }}</div>
        <div class="info-item"><span class="info-label">Reg Number:</span> {{ $child->patient->reg_number }}</div>
        <div class="info-item"><span class="info-label">Parent:</span> {{ $child->patient->name }}</div>
        <div class="info-item"><span class="info-label">Age:</span> {{ $child->age_in_months }} months</div>
    </div>

    <div class="section">
        <div class="section-title">Overall Progress: {{ $summary['overall_completion_percent'] }}%</div>
    </div>

    <div class="section">
        <div class="section-title">Vaccination Progress ({{ $summary['vaccinations']['completion_percent'] }}%)</div>
        <table>
            <thead>
                <tr>
                    <th>Vaccine</th>
                    <th>Doses Given</th>
                    <th>Doses Expected</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary['vaccinations']['vaccines'] as $vax)
                <tr>
                    <td>{{ $vax['vaccine_name'] }}</td>
                    <td>{{ $vax['doses_given'] }}</td>
                    <td>{{ $vax['doses_expected'] }}</td>
                    <td>
                        @if($vax['is_complete']) <span class="badge-green">Complete</span>
                        @elseif($vax['overdue']) <span class="badge-red">Overdue</span>
                        @else <span class="badge-amber">Pending</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Vitamin A @if($summary['vitamin_a']['milestones_due'] > 0)({{ $summary['vitamin_a']['completion_percent'] }}%)@else(Not yet due)@endif</div>
        <table>
            <thead><tr><th>Milestone</th><th>Status</th><th>Date Given</th></tr></thead>
            <tbody>
                @foreach($summary['vitamin_a']['milestones'] as $ms)
                <tr>
                    <td>Month {{ $ms['month'] }}</td>
                    <td>
                        @if($ms['given']) <span class="badge-green">Completed</span>
                        @elseif($ms['overdue']) <span class="badge-red">Overdue</span>
                        @elseif($ms['is_due']) <span class="badge-amber">Pending</span>
                        @else <span>Future</span>
                        @endif
                    </td>
                    <td>{{ $ms['given'] ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Deworming @if($summary['deworming']['milestones_due'] > 0)({{ $summary['deworming']['completion_percent'] }}%)@else(Not yet due)@endif</div>
        <table>
            <thead><tr><th>Milestone</th><th>Status</th><th>Date Given</th></tr></thead>
            <tbody>
                @foreach($summary['deworming']['milestones'] as $ms)
                <tr>
                    <td>Month {{ $ms['month'] }}</td>
                    <td>
                        @if($ms['given']) <span class="badge-green">Completed</span>
                        @elseif($ms['overdue']) <span class="badge-red">Overdue</span>
                        @elseif($ms['is_due']) <span class="badge-amber">Pending</span>
                        @else <span>Future</span>
                        @endif
                    </td>
                    <td>{{ $ms['given'] ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Growth Monitoring ({{ $summary['growth']['completion_percent'] }}%)</div>
        <p>Total visits: {{ $summary['growth']['total_visits'] }}</p>
        @if($summary['growth']['latest_visit'])
        <p>Latest: {{ $summary['growth']['latest_visit']['date'] }} — {{ $summary['growth']['latest_visit']['weight'] }} kg — {{ strtoupper($summary['growth']['latest_visit']['status']) }}</p>
        @endif
        @if(count($summary['growth']['weight_trend']))
        <table>
            <thead><tr><th>Date</th><th>Weight (kg)</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($summary['growth']['weight_trend'] as $wt)
                <tr>
                    <td>{{ $wt['date'] }}</td>
                    <td>{{ $wt['weight_kg'] }}</td>
                    <td>{{ strtoupper($wt['status']) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <div class="footer">
        Generated: {{ $today }} — Data accurate as of {{ $today }}
    </div>
</body>
</html>
