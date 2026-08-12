<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-text-primary leading-tight">
                Child Health Card — {{ $child->name }}
                <span class="text-text-muted font-mono text-sm ml-2">#{{ $child->patient->reg_number }}</span>
            </h2>
            <a href="{{ route('parent.records') }}" class="text-sm text-text-secondary hover:underline">← Back</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-success-bg border border-success text-success px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Child Info Bar --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><dt class="text-text-secondary">Name</dt><dd class="font-medium text-text-primary">{{ $child->name }}</dd></div>
                    <div><dt class="text-text-secondary">DOB</dt><dd class="text-text-primary">{{ $child->dob->format('d M Y') }} ({{ $child->age_in_months }} months)</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Gender') }}</dt><dd class="text-text-primary">{{ __('patients.' . $child->gender) }}</dd></div>
                    <div><dt class="text-text-secondary">Birth Weight</dt><dd class="text-text-primary">{{ $child->birth_weight_kg ?? '—' }} kg</dd></div>
                    <div><dt class="text-text-secondary">Parent</dt><dd class="text-text-primary">{{ $child->patient->name }}</dd></div>
                    <div><dt class="text-text-secondary">Reg Number</dt><dd class="font-mono text-text-primary">{{ $child->patient->reg_number }}</dd></div>
                </dl>
            </div>

            {{-- Overall Progress Ring --}}
            <div class="bg-surface border border-border rounded-lg p-6 text-center">
                <h3 class="text-lg font-medium text-text-primary mb-4">Overall Health Card Progress</h3>
                @php
                    $pct = $summary['overall_completion_percent'];
                    $color = $summary['card_color'];
                    $bgColor = match($color) {
                        'green' => 'stroke-green-500',
                        'amber' => 'stroke-yellow-500',
                        'red'   => 'stroke-red-500',
                        default => 'stroke-gray-400',
                    };
                    $ringColor = match($color) {
                        'green' => 'text-green-500',
                        'amber' => 'text-yellow-500',
                        'red'   => 'text-red-500',
                        default => 'text-gray-400',
                    };
                    $label = match($color) {
                        'green' => 'On Track',
                        'amber' => 'Needs Attention',
                        'red'   => 'Critical',
                        default => '',
                    };
                @endphp
                <div class="inline-flex items-center justify-center">
                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 36 36">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3" class="text-text-muted"/>
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="currentColor" stroke-width="3"
                            stroke-dasharray="96" stroke-dashoffset="{{ 96 - (96 * $pct / 100) }}"
                            stroke-linecap="round" class="{{ $bgColor }}"/>
                    </svg>
                    <span class="absolute text-2xl font-bold {{ $ringColor }}">{{ $pct }}%</span>
                </div>
                <p class="mt-2 text-sm font-medium {{ $ringColor }}">{{ $label }}</p>
            </div>

            {{-- Download Buttons --}}
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('parent.child.pdf.summary', $child) }}" class="px-4 py-2 text-sm text-white bg-primary hover:bg-primary-dark rounded-md">Download Health Summary (PDF)</a>
                <a href="{{ route('parent.child.pdf.vaccinations', $child) }}" class="px-4 py-2 text-sm text-white bg-primary hover:bg-primary-dark rounded-md">Download Vaccination Record (PDF)</a>
                <a href="{{ route('parent.child.pdf.growth', $child) }}" class="px-4 py-2 text-sm text-white bg-primary hover:bg-primary-dark rounded-md">Download Growth Report (PDF)</a>
            </div>

            {{-- Four Progress Panels --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Panel A: Vaccinations --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-2">Vaccinations</h3>
                    <p class="text-sm text-text-secondary mb-4">
                        {{ $summary['vaccinations']['total_doses_given'] }} / {{ $summary['vaccinations']['total_doses_expected'] }} doses
                        ({{ $summary['vaccinations']['completion_percent'] }}%)
                    </p>
                    <div class="space-y-2">
                        @foreach($summary['vaccinations']['vaccines'] as $vax)
                        <div class="flex items-center justify-between text-sm border-b pb-1">
                            <span class="font-medium">{{ $vax['vaccine_name'] }}</span>
                            <span class="flex items-center gap-1">
                                {{ $vax['doses_given'] }}/{{ $vax['doses_expected'] }}
                                @if($vax['is_complete'])
                                <svg class="w-4 h-4 text-success" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                @elseif($vax['overdue'])
                                <span class="bg-danger-bg text-danger text-xs px-1.5 py-0.5 rounded font-medium">OVERDUE</span>
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Panel B: Vitamin A --}}
                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-2">Vitamin A</h3>
                    @php $va = $summary['vitamin_a']; @endphp
                    <p class="text-sm text-text-secondary mb-4">
                        {{ $va['milestones_completed'] }} / {{ $va['milestones_due'] }} due milestones
                        ({{ $va['completion_percent'] }}%)
                    </p>
                    <div class="space-y-1">
                        @foreach($va['milestones'] as $ms)
                        <div class="flex items-center justify-between text-sm">
                            <span class="{{ $ms['is_due'] ? '' : 'text-text-muted' }}">
                                Month {{ $ms['month'] }}
                                @if(!$ms['is_due'])<span class="text-xs">(future)</span>@endif
                            </span>
                            <span>
                                @if($ms['given'])
                                    <span class="text-success text-xs">{{ $ms['given'] }}</span>
                                @elseif($ms['overdue'])
                                    <span class="bg-danger-bg text-danger text-xs px-1.5 py-0.5 rounded font-medium">OVERDUE</span>
                                @elseif($ms['is_due'])
                                    <span class="text-warning text-xs">Pending</span>
                                @else
                                    <span class="text-text-muted text-xs">—</span>
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Panel C: Deworming --}}
                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-2">Deworming</h3>
                    @php $dw = $summary['deworming']; @endphp
                    <p class="text-sm text-text-secondary mb-4">
                        {{ $dw['milestones_completed'] }} / {{ $dw['milestones_due'] }} due milestones
                        ({{ $dw['completion_percent'] }}%)
                    </p>
                    <div class="space-y-1">
                        @foreach($dw['milestones'] as $ms)
                        <div class="flex items-center justify-between text-sm">
                            <span class="{{ $ms['is_due'] ? '' : 'text-text-muted' }}">
                                Month {{ $ms['month'] }}
                                @if(!$ms['is_due'])<span class="text-xs">(future)</span>@endif
                            </span>
                            <span>
                                @if($ms['given'])
                                    <span class="text-success text-xs">{{ $ms['given'] }}</span>
                                @elseif($ms['overdue'])
                                    <span class="bg-danger-bg text-danger text-xs px-1.5 py-0.5 rounded font-medium">OVERDUE</span>
                                @elseif($ms['is_due'])
                                    <span class="text-warning text-xs">Pending</span>
                                @else
                                    <span class="text-text-muted text-xs">—</span>
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Panel D: Growth --}}
                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-2">Growth Monitoring</h3>
                    @php $gr = $summary['growth']; @endphp
                    <p class="text-sm text-text-secondary mb-2">Total visits: {{ $gr['total_visits'] }}</p>
                    @if($gr['latest_visit'])
                    <div class="mb-3">
                        <span class="text-sm font-medium">Latest: </span>
                        <span class="text-sm">{{ $gr['latest_visit']['date'] }} — {{ $gr['latest_visit']['weight'] }} kg</span>
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                            {{ $gr['latest_visit']['status'] === 'nzuri' ? 'bg-success-bg text-success' : ($gr['latest_visit']['status'] === 'hafifu' ? 'bg-warning-bg text-warning' : 'bg-danger-bg text-danger') }}">
                            {{ strtoupper($gr['latest_visit']['status']) }}
                        </span>
                    </div>
                    @endif
                    @if(count($gr['weight_trend']))
                    <div class="space-y-1">
                        <p class="text-xs font-medium text-text-secondary mb-1">Last 5 visits:</p>
                        @foreach($gr['weight_trend'] as $wt)
                        <div class="flex justify-between text-xs text-text-secondary border-l-2 border-info pl-2">
                            <span>{{ $wt['date'] }}</span>
                            <span>{{ $wt['weight_kg'] }} kg</span>
                            <span class="font-medium
                                {{ $wt['status'] === 'nzuri' ? 'text-success' : ($wt['status'] === 'hafifu' ? 'text-warning' : 'text-danger') }}">
                                {{ strtoupper($wt['status']) }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
