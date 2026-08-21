<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', __('Patient Details'))
    <x-slot name="header">
        <a href="{{ route('rch.patients.index') }}" class="text-sm text-gray-500 hover:underline">&larr; {{ __('Back') }}</a>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Patient Info --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <h3 class="text-lg font-medium text-text-primary mb-4">{{ __('Patient Information') }}</h3>
                <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div><dt class="text-text-secondary">{{ __('Name') }}</dt><dd class="font-medium text-text-primary">{{ $patient->name }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('DOB') }}</dt><dd class="text-text-primary">{{ $patient->dob->format('d M Y') }} ({{ $patient->age() }} yrs)</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Gender') }}</dt><dd class="text-text-primary">{{ __('patients.' . $patient->gender) }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Category') }}</dt><dd>
                        <span class="px-2 py-0.5 rounded text-xs
                            {{ $patient->patient_category === 'postnatal' ? 'bg-success-bg text-success' : 'bg-info-bg text-info' }}">
                            {{ __('patients.' . $patient->patient_category) }}
                        </span>
                    </dd></div>
                    <div><dt class="text-text-secondary">{{ __('Phone') }}</dt><dd class="text-text-primary">{{ $patient->phone ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Next of Kin') }}</dt><dd class="text-text-primary">{{ $patient->next_of_kin ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Next of Kin Phone') }}</dt><dd class="text-text-primary">{{ $patient->next_of_kin_phone ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- Maternal Records --}}
            <div class="bg-surface border border-border rounded-lg p-6" x-data="{ showSuggest: false }">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-text-primary">{{ __('Maternal Records') }}</h3>
                    <div class="flex gap-2">
                        <a href="{{ route('rch.patients.records.create', $patient) }}"
                           class="bg-primary text-white px-3 py-1.5 rounded text-sm hover:bg-primary-dark">+ {{ __('Add Record') }}</a>
                        <button type="button" @click="showSuggest = ! showSuggest"
                                class="px-3 py-1.5 rounded text-sm border border-primary text-primary hover:bg-primary-tint">
                            {{ __('Suggest Next Visit') }}
                        </button>
                    </div>
                </div>
                {{-- Visit progress vs recommended WHO contact count --}}
                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1 text-sm">
                        <span class="text-text-secondary">
                            {{ $progress['visits_completed'] }} {{ __('of') }} {{ $progress['visits_recommended'] }} {{ __('recommended') }} {{ __('patients.' . $progress['category']) }} {{ __('visits') }}
                        </span>
                        @if($progress['is_complete'])
                            <span class="px-2 py-0.5 rounded text-xs font-medium bg-success-bg text-success">{{ __('Complete') }}</span>
                        @endif
                    </div>
                    <div class="h-2 rounded overflow-hidden bg-border">
                        <div class="h-2 rounded {{ $progress['is_complete'] ? 'bg-success' : 'bg-info' }}"
                             style="width: {{ min(100, $progress['visits_recommended'] > 0 ? round($progress['visits_completed'] * 100 / $progress['visits_recommended']) : 0) }}%"></div>
                    </div>
                </div>

                {{-- Next-visit suggestion (RCH suggests, secretary approves) --}}
                <div x-show="showSuggest" class="border rounded-lg p-4 mb-4 bg-surface">
                    <form action="{{ route('rch.patients.maternal-visit-suggestions.store', $patient) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('Visit Type') }} *</label>
                                <select name="visit_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                    <option value="antenatal" {{ old('visit_type', $patient->patient_category) === 'antenatal' ? 'selected' : '' }}>{{ __('patients.antenatal') }}</option>
                                    <option value="postnatal" {{ old('visit_type', $patient->patient_category) === 'postnatal' ? 'selected' : '' }}>{{ __('patients.postnatal') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('Suggested Date') }} *</label>
                                <input type="date" name="suggested_date" value="{{ old('suggested_date', $nextVisitDate?->format('Y-m-d')) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            </div>
                        </div>
                        @if(! $nextVisitDate)
                            <p class="text-xs text-warning">{{ __('No automatic date available (schedule exhausted or no child anchor) — please set the date manually.') }}</p>
                        @endif
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Reason') }} <span class="text-gray-400">{{ __('(optional)') }}</span></label>
                            <input type="text" name="reason" value="{{ old('reason') }}" placeholder="{{ __('e.g. Next scheduled ANC contact') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="bg-primary text-white px-4 py-1.5 rounded text-sm hover:bg-primary-dark">{{ __('Submit Suggestion') }}</button>
                        </div>
                    </form>
                </div>
                @forelse($patient->maternalRecords as $record)
                <div class="border rounded p-4 mb-3 text-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="font-medium">{{ $record->visit_date->format('d M Y') }}</span>
                            <span class="ml-2 px-2 py-0.5 bg-info-bg text-info rounded text-xs capitalize">
                                {{ __('patients.' . $record->visit_type) }}
                                @if($patient->patient_category === 'postnatal' && $record->visit_type === 'antenatal')
                                    ({{ __('Past') }})
                                @endif
                            </span>
                        </div>
                        <div class="space-x-2">
                            <a href="{{ route('rch.patients.records.edit', [$patient, $record]) }}" class="text-warning hover:underline">{{ __('Edit') }}</a>
                            <form action="{{ route('rch.patients.records.destroy', [$patient, $record]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('{{ __('Delete') }} this record?')">
                                @csrf @method('DELETE')
                                <button class="text-danger hover:underline">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-2 text-text-secondary">
                        <span>{{ __('Weeks') }}: {{ $record->gestation_weeks ?? '—' }}</span>
                        <span>{{ __('Weight') }}: {{ $record->weight_kg ? $record->weight_kg.'kg' : '—' }}</span>
                        <span>{{ __('BP') }}: {{ $record->blood_pressure ?? '—' }}</span>
                    </div>
                    @if($record->diagnosis)
                    <p class="mt-2 text-text-primary"><span class="font-medium">{{ __('Diagnosis') }}:</span> {{ $record->diagnosis }}</p>
                    @endif
                    <p class="mt-1 text-text-muted text-xs">{{ __('Recorded by') }} {{ $record->rchUser->name }}</p>
                </div>
                @empty
                <p class="text-text-muted text-sm">{{ __('No maternal records yet.') }}</p>
                @endforelse
            </div>

            {{-- Children --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-text-primary">{{ __('Children') }}</h3>
                    <a href="{{ route('rch.patients.children.create', $patient) }}"
                       class="bg-primary text-white px-3 py-1.5 rounded text-sm hover:bg-primary-dark">+ {{ __('Add Child') }}</a>
                </div>
                @forelse($patient->children as $child)
                <div class="border rounded p-4 mb-3 text-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <a href="{{ route('rch.children.show', $child) }}" class="font-medium text-primary hover:underline">
                                {{ $child->name }}
                            </a>
                            <span class="ml-2 text-text-secondary">{{ $child->dob->format('d M Y') }} ({{ $child->ageInMonths() }} {{ __('months') }})</span>
                            <span class="ml-2 text-text-primary">{{ __('patients.' . $child->gender) }}</span>
                        </div>
                        <div class="space-x-2">
                            <a href="{{ route('rch.patients.children.edit', [$patient, $child]) }}" class="text-warning hover:underline">{{ __('Edit') }}</a>
                            <form action="{{ route('rch.patients.children.destroy', [$patient, $child]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('{{ __('Delete') }} this child record?')">
                                @csrf @method('DELETE')
                                <button class="text-danger hover:underline">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                    {{-- Vaccinations summary --}}
                    @if($child->vaccinations->count())
                    <div class="mt-3 ml-2">
                        <p class="text-xs font-medium text-text-secondary mb-1">{{ __('Vaccinations') }}:</p>
                        @foreach($child->vaccinations as $vax)
                        <div class="flex justify-between text-xs text-text-secondary border-l-2 {{ $vax->isDue() ? 'border-danger' : 'border-success' }} pl-2 mb-1">
                            <span>{{ $vax->vaccine_name }} &mdash; {{ $vax->date_given->format('d M Y') }}</span>
                            <span class="{{ $vax->isDue() ? 'text-danger font-medium' : 'text-text-muted' }}">
                                {{ __('Next') }}: {{ $vax->next_due ? $vax->next_due->format('d M Y') : '—' }}
                            </span>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-text-muted text-sm">{{ __('No children recorded.') }}</p>
                @endforelse
            </div>

        </div>
    </div>
</x-sidebar-layout>
