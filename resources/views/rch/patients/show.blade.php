<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', __('Patient Details'))
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $patient->name }}
                <span class="text-gray-400 font-mono text-sm ml-2">{{ $patient->reg_number }}</span>
            </h2>
            <a href="{{ route('rch.patients.index') }}" class="text-sm text-gray-500 hover:underline">&larr; {{ __('Back') }}</a>
        </div>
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
                    <div><dt class="text-text-secondary">{{ __('Phone') }}</dt><dd class="text-text-primary">{{ $patient->phone ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Next of Kin') }}</dt><dd class="text-text-primary">{{ $patient->next_of_kin ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Next of Kin Phone') }}</dt><dd class="text-text-primary">{{ $patient->next_of_kin_phone ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- Maternal Records --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-text-primary">{{ __('Maternal Records') }}</h3>
                    <a href="{{ route('rch.patients.records.create', $patient) }}"
                       class="bg-primary text-white px-3 py-1.5 rounded text-sm hover:bg-primary-dark">+ {{ __('Add Record') }}</a>
                </div>
                @forelse($patient->maternalRecords as $record)
                <div class="border rounded p-4 mb-3 text-sm">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="font-medium">{{ $record->visit_date->format('d M Y') }}</span>
                            <span class="ml-2 px-2 py-0.5 bg-info-bg text-info rounded text-xs capitalize">{{ $record->visit_type }}</span>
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