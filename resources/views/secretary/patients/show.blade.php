<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', 'Patient Details')
    <x-slot name="header">
        <a href="{{ route('secretary.patients.edit', $patient) }}"
           class="bg-yellow-500 text-white px-4 py-2 rounded-md text-sm hover:bg-yellow-600 dark:bg-yellow-500 dark:hover:bg-yellow-600">Edit</a>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Patient Info --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <h3 class="text-lg font-medium text-text-primary mb-4">Patient Information</h3>
                <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div><dt class="text-text-secondary">Name</dt><dd class="font-medium text-text-primary">{{ $patient->name }}</dd></div>
                    <div><dt class="text-text-secondary">DOB</dt><dd class="text-text-primary">{{ $patient->dob->format('d M Y') }} ({{ $patient->age() }} yrs)</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Gender') }}</dt><dd class="text-text-primary">{{ __('patients.' . $patient->gender) }}</dd></div>
                    <div><dt class="text-text-secondary">{{ __('Category') }}</dt><dd>
                        <span class="px-2 py-0.5 rounded text-xs
                            {{ $patient->patient_category === 'postnatal' ? 'bg-success-bg text-success' : 'bg-info-bg text-info' }}">
                            {{ __('patients.' . $patient->patient_category) }}
                        </span>
                    </dd></div>
                    <div><dt class="text-text-secondary">Phone</dt><dd class="text-text-primary">{{ $patient->phone ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">Next of Kin</dt><dd class="text-text-primary">{{ $patient->next_of_kin ?? '—' }}</dd></div>
                    <div><dt class="text-text-secondary">NOK Phone</dt><dd class="text-text-primary">{{ $patient->next_of_kin_phone ?? '—' }}</dd></div>
                    <div class="col-span-2 md:col-span-3"><dt class="text-text-secondary">Address</dt><dd class="text-text-primary">{{ $patient->address ?? '—' }}</dd></div>
                    <div class="col-span-2 md:col-span-3"><dt class="text-text-secondary">Medical Notes</dt><dd class="text-text-primary">{{ $patient->medical_notes ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- Children - postnatal only: basic info, no clinical detail (RCH-only) --}}
            @if($patient->patient_category === 'postnatal')
            <div class="bg-surface border border-border rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-text-primary">Children ({{ $patient->children->count() }})</h3>
                    <a href="{{ route('secretary.patients.children.create', $patient) }}"
                       class="bg-primary text-white px-3 py-1.5 rounded text-sm hover:bg-primary-dark">+ {{ __('Add Child') }}</a>
                </div>
                @forelse($patient->children as $child)
                    <div class="border rounded p-3 mb-2 text-sm">
                        <span class="font-medium">{{ $child->name }}</span> —
                        <span class="text-text-secondary">{{ $child->dob->format('d M Y') }} ({{ $child->ageInMonths() }} months)</span> —
                        <span class="text-text-primary">{{ __('patients.' . $child->gender) }}</span>
                    </div>
                @empty
                    <p class="text-text-muted text-sm">{{ __('No children recorded.') }}</p>
                @endforelse
            </div>
            @endif

            {{-- Appointments --}}
            <div class="bg-surface border border-border rounded-lg p-6">
                <h3 class="text-lg font-medium text-text-primary mb-4">Appointments ({{ $patient->appointments->count() }})</h3>
                @forelse($patient->appointments as $appt)
                    <div class="border rounded p-3 mb-2 text-sm flex justify-between">
                        <span class="text-text-secondary">{{ $appt->scheduled_at->format('d M Y H:i') }} — {{ __($appt->type) }}</span>
                        <span class="capitalize px-2 py-0.5 rounded text-xs font-semibold
                            {{ $appt->status === 'confirmed' ? 'bg-success-bg text-success' : '' }}
                            {{ $appt->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                            {{ $appt->status === 'arrived'   ? 'bg-info-bg text-info' : '' }}
                            {{ $appt->status === 'completed' ? 'bg-info-bg text-info' : '' }}
                            {{ $appt->status === 'cancelled' ? 'bg-danger-bg text-danger' : '' }}">
                            {{ __(ucfirst($appt->status)) }}
                        </span>
                    </div>
                @empty
                    <p class="text-text-muted text-sm">No appointments yet.</p>
                @endforelse
            </div>

        </div>
    </div>
</x-sidebar-layout>
