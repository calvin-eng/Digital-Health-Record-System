<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', __('Child Health Card'))
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Child Health Card') }} &mdash; {{ $child->name }}
                <span class="text-gray-400 font-mono text-sm ml-2">#{{ $child->patient->reg_number }}</span>
            </h2>
            <a href="{{ route('rch.patients.show', $child->patient_id) }}" class="text-sm text-gray-500 hover:underline">&larr; {{ __('Back') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Section 1: Child Info Bar --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><dt class="text-text-secondary">{{ __('Name') }}</dt><dd class="font-medium text-text-primary">{{ $child->name }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('DOB') }}</dt><dd class="text-text-primary">{{ $child->dob->format('d M Y') }} ({{ $child->age_in_months }} {{ __('months') }})</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Gender') }}</dt><dd class="text-text-primary">{{ __('patients.' . $child->gender) }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Birth Weight') }}</dt><dd class="text-text-primary">{{ $child->birth_weight_kg ?? '&mdash;' }} kg</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Parent') }}</dt><dd class="text-text-primary">{{ $child->patient->name }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Reg Number') }}</dt><dd class="font-mono text-text-primary">{{ $child->patient->reg_number }}</dd></div>
                </dl>
            </div>

            {{-- Section 2: Overall Progress Ring --}}
            <div class="bg-surface border border-border rounded-lg p-6 text-center">
                <h3 class="text-lg font-medium text-text-primary mb-4">{{ __('Overall Health Card Progress') }}</h3>
                @php
                    $pct = $summary['overall_completion_percent'];
                    $color = $summary['card_color'];
                    $ringColor = match($color) {
                        'green' => 'text-success',
                        'amber' => 'text-warning',
                        'red'   => 'text-danger',
                        default => 'text-text-muted',
                    };
                    $bgColor = match($color) {
                        'green' => 'stroke-success',
                        'amber' => 'stroke-warning',
                        'red'   => 'stroke-danger',
                        default => 'stroke-text-muted',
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

            {{-- Section 3: Four Progress Panels --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Panel A: Vaccinations --}}
                <div class="bg-surface border border-border rounded-lg p-6">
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

            {{-- Section 4: Tabbed Forms --}}
            <div class="bg-surface border border-border rounded-lg p-6" x-data="{ tab: 'vaccination' }">
                <div class="border-b border-gray-200 mb-6">
                    <nav class="-mb-px flex space-x-4">
                        <button @click="tab = 'vaccination'" :class="{ 'border-primary text-primary': tab === 'vaccination', 'border-transparent text-text-secondary hover:text-text-primary': tab !== 'vaccination' }" class="px-3 py-2 text-sm font-medium border-b-2">Vaccination Schedule</button>
                        <button @click="tab = 'growth'" :class="{ 'border-primary text-primary': tab === 'growth', 'border-transparent text-text-secondary hover:text-text-primary': tab !== 'growth' }" class="px-3 py-2 text-sm font-medium border-b-2">Record Growth</button>
                        <button @click="tab = 'vitamin'" :class="{ 'border-primary text-primary': tab === 'vitamin', 'border-transparent text-text-secondary hover:text-text-primary': tab !== 'vitamin' }" class="px-3 py-2 text-sm font-medium border-b-2">Record Vitamin A</button>
                        <button @click="tab = 'deworming'" :class="{ 'border-primary text-primary': tab === 'deworming', 'border-transparent text-text-secondary hover:text-text-primary': tab !== 'deworming' }" class="px-3 py-2 text-sm font-medium border-b-2">Record Deworming</button>
                    </nav>
                </div>

                @php
                    $vaxSchedule = config('vaccine-schedule');
                    $maxDoses = max(array_column($vaxSchedule, 'doses'));

                    $givenDoses = [];
                    foreach ($child->vaccinations->groupBy('vaccine_name') as $vName => $vGroup) {
                        $sorted = $vGroup->sortBy('date_given')->values();
                        foreach ($sorted as $i => $vax) {
                            $dNum = $vax->dose_number ?? ($i + 1);
                            $givenDoses[$vName][$dNum] = $vax;
                        }
                    }

                    function schedKey($key) {
                        if ($key === 'birth') return ['w' => 0, 'm' => 0];
                        if (str_starts_with($key, 'week_')) return ['w' => (int)substr($key, 5), 'm' => 0];
                        if (str_starts_with($key, 'month_')) return ['w' => 0, 'm' => (int)substr($key, 6)];
                        return ['w' => 0, 'm' => 0];
                    }

                    function ageDate($dob, $key) {
                        $a = schedKey($key);
                        return $dob->copy()->addWeeks($a['w'])->addMonths($a['m']);
                    }
                @endphp

                {{-- Tab 1: Vaccination Schedule Table --}}
                <div x-show="tab === 'vaccination'">
                    @if ($errors->any())
                        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <h4 class="text-lg font-medium text-gray-900 mb-2">RCH1 Vaccination Schedule</h4>
                    <p class="text-sm text-gray-500 mb-4">
                        {{ $summary['vaccinations']['total_doses_given'] }} / {{ $summary['vaccinations']['total_doses_expected'] }} doses recorded
                    </p>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border-collapse">
                            <thead>
                                <tr class="bg-gray-50">
                                    <th class="text-left px-3 py-2 border-b font-medium text-gray-700">Vaccine</th>
                                    @for($d = 1; $d <= $maxDoses; $d++)
                                        <th class="text-center px-3 py-2 border-b font-medium text-gray-700">Dose {{ $d }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vaxSchedule as $name => $info)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-3 py-3 font-medium whitespace-nowrap">{{ $name }}</td>
                                        @for($d = 1; $d <= $maxDoses; $d++)
                                            <td class="px-3 py-3 text-center align-middle">
                                                @if($d <= $info['doses'])
                                                    @php $recorded = $givenDoses[$name][$d] ?? null; @endphp
                                                    @if($recorded)
                                                        <span class="inline-flex items-center gap-1 text-green-700 bg-green-50 px-2 py-1 rounded text-xs font-medium whitespace-nowrap">
                                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                            {{ $recorded->date_given->format('d M Y') }}
                                                        </span>
                                                    @else
                                                        @php
                                                            $idx = $d - 1;
                                                            $key = $info['schedule'][$idx] ?? '';
                                                            $age = schedKey($key);
                                                            $nextKey = $info['schedule'][$idx + 1] ?? null;
                                                            $nextDate = $nextKey ? ageDate($child->dob, $nextKey)->format('Y-m-d') : '';
                                                        @endphp
                                                        <form action="{{ route('rch.children.vaccinations.store', $child) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="vaccine_name" value="{{ $name }}">
                                                            <input type="hidden" name="dose_number" value="{{ $d }}">
                                                            <input type="hidden" name="scheduled_age_weeks" value="{{ $age['w'] }}">
                                                            <input type="hidden" name="scheduled_age_months" value="{{ $age['m'] }}">
                                                            <input type="hidden" name="next_due" value="{{ $nextDate }}">
                                                            <div class="flex items-center gap-1 justify-center">
                                                                <input type="date" name="date_given" value="{{ date('Y-m-d') }}" required
                                                                    class="w-28 text-xs border-gray-300 rounded shadow-sm">
                                                                <button type="submit" class="text-xs px-2 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 whitespace-nowrap">Record</button>
                                                            </div>
                                                        </form>
                                                    @endif
                                                @else
                                                    <span class="text-gray-300 text-xs">&mdash;</span>
                                                @endif
                                            </td>
                                        @endfor
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 2: Growth --}}
                <div x-show="tab === 'growth'">
                    @if ($errors->any())
                        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('rch.children.growth-records.store', $child) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Visit Date *</label>
                                <input type="date" name="visit_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Weight (kg) *</label>
                                <input type="number" step="0.01" name="weight_kg" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Height (cm)</label>
                                <input type="number" step="0.01" name="height_cm" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Growth Status *</label>
                                <select name="growth_status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <option value="nzuri">Nzuri (Good)</option>
                                    <option value="hafifu">Hafifu (Moderate)</option>
                                    <option value="mbaya">Mbaya (Poor)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Return Date</label>
                                <input type="date" name="return_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Notes</label>
                            <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm"></textarea>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-md">Record Growth</button>
                        </div>
                    </form>
                </div>

                {{-- Tab 3: Vitamin A --}}
                <div x-show="tab === 'vitamin'">
                    @if ($errors->any())
                        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('rch.children.vitamin-records.store', $child) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Given Date *</label>
                                <input type="date" name="given_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Month Milestone *</label>
                                <select name="month_milestone" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <option value="">Select month...</option>
                                    @foreach([6,12,18,24,30,36,42,48,54] as $m)
                                    @php $given = $child->childVitaminRecords->where('month_milestone', $m)->first(); @endphp
                                    <option value="{{ $m }}" {{ $given ? 'disabled' : '' }} {{ old('month_milestone') == $m ? 'selected' : '' }}>
                                        {{ $given ? '✓ ' : '  ' }}Month {{ $m }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Dose Number</label>
                                <input type="number" name="dose_number" min="1" value="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-md">Record Vitamin A</button>
                        </div>
                    </form>
                </div>

                {{-- Tab 4: Deworming --}}
                <div x-show="tab === 'deworming'">
                    @if ($errors->any())
                        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('rch.children.deworming-records.store', $child) }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Given Date *</label>
                                <input type="date" name="given_date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Month Milestone *</label>
                                <select name="month_milestone" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <option value="">Select month...</option>
                                    @foreach([12,18,24,30,36,42,48,54] as $m)
                                    @php $given = $child->childDewormingRecords->where('month_milestone', $m)->first(); @endphp
                                    <option value="{{ $m }}" {{ $given ? 'disabled' : '' }} {{ old('month_milestone') == $m ? 'selected' : '' }}>
                                        {{ $given ? '✓ ' : '  ' }}Month {{ $m }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Drug Used</label>
                                <input type="text" name="drug_used" placeholder="e.g. Albendazole" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-md">Record Deworming</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-sidebar-layout>
