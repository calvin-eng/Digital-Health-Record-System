<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Health Records</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(!$patient)
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
                    Your account is not yet linked to a patient record. Please contact the clinic secretary.
                </div>
            @else
                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-4">My Information</h3>
                    <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                        <div><dt class="text-text-secondary">Name</dt><dd class="font-medium text-text-primary">{{ $patient->name }}</dd></div>
                        <div><dt class="text-text-secondary">Reg No.</dt><dd class="font-mono text-text-primary">{{ $patient->reg_number }}</dd></div>
                        <div><dt class="text-text-secondary">DOB</dt><dd class="text-text-primary">{{ $patient->dob->format('d M Y') }}</dd></div>
                    </dl>
                </div>

                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-4">My Maternal Records</h3>
                    @forelse($patient->maternalRecords as $record)
                    <div class="border rounded p-4 mb-3 text-sm">
                        <span class="font-medium">{{ $record->visit_date->format('d M Y') }}</span>
                        <span class="ml-2 px-2 py-0.5 bg-info-bg text-info rounded text-xs capitalize">{{ $record->visit_type }}</span>
                        @if($record->diagnosis)
                        <p class="mt-2 text-text-primary"><span class="font-medium">Notes:</span> {{ $record->diagnosis }}</p>
                        @endif
                    </div>
                    @empty
                    <p class="text-text-muted text-sm">No maternal records yet.</p>
                    @endforelse
                </div>

                <div class="bg-surface border border-border rounded-lg p-6">
                    <h3 class="text-lg font-medium text-text-primary mb-4">My Children</h3>
                    @forelse($patient->children as $child)
                    <div class="border rounded p-4 mb-3 text-sm">
                        <span class="font-medium">{{ $child->name }}</span>
                        <span class="ml-2 text-text-secondary">{{ $child->dob->format('d M Y') }} ({{ $child->ageInMonths() }} months)</span>
                        @if($child->vaccinations->count())
                        <div class="mt-2 ml-2">
                            <p class="text-xs font-medium text-text-secondary mb-1">Vaccination History:</p>
                            @foreach($child->vaccinations as $vax)
                            <div class="text-xs text-text-secondary border-l-2 {{ $vax->isDue() ? 'border-danger' : 'border-success' }} pl-2 mb-1">
                                {{ $vax->vaccine_name }} — Given: {{ $vax->date_given->format('d M Y') }}
                                @if($vax->next_due)
                                    — <span class="{{ $vax->isDue() ? 'text-danger font-medium' : '' }}">Next: {{ $vax->next_due->format('d M Y') }}</span>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @empty
                    <p class="text-text-muted text-sm">No children recorded.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</x-app-layout>