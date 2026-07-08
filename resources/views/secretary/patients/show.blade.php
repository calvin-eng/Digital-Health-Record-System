<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', 'Patient Details')
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $patient->name }} <span class="text-gray-400 font-mono text-sm ml-2">{{ $patient->reg_number }}</span>
            </h2>
            <a href="{{ route('secretary.patients.edit', $patient) }}"
               class="bg-yellow-500 text-white px-4 py-2 rounded-md text-sm hover:bg-yellow-600 dark:bg-yellow-500 dark:hover:bg-yellow-600">Edit</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Patient Info --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Patient Information</h3>
                <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div><dt class="text-gray-500">Name</dt><dd class="font-medium">{{ $patient->name }}</dd></div>
                    <div><dt class="text-gray-500">DOB</dt><dd>{{ $patient->dob->format('d M Y') }} ({{ $patient->age() }} yrs)</dd></div>
                    <div><dt class="text-gray-500">Gender</dt><dd class="capitalize">{{ $patient->gender }}</dd></div>
                    <div><dt class="text-gray-500">Phone</dt><dd>{{ $patient->phone ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">Next of Kin</dt><dd>{{ $patient->next_of_kin ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">NOK Phone</dt><dd>{{ $patient->next_of_kin_phone ?? '—' }}</dd></div>
                    <div class="col-span-2 md:col-span-3"><dt class="text-gray-500">Address</dt><dd>{{ $patient->address ?? '—' }}</dd></div>
                    <div class="col-span-2 md:col-span-3"><dt class="text-gray-500">Medical Notes</dt><dd>{{ $patient->medical_notes ?? '—' }}</dd></div>
                </dl>
            </div>

            {{-- Children --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Children ({{ $patient->children->count() }})</h3>
                @forelse($patient->children as $child)
                    <div class="border rounded p-3 mb-2 text-sm">
                        <span class="font-medium">{{ $child->name }}</span> —
                        {{ $child->dob->format('d M Y') }} ({{ $child->ageInMonths() }} months) —
                        {{ ucfirst($child->gender) }}
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">No children recorded.</p>
                @endforelse
            </div>

            {{-- Appointments --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Appointments ({{ $patient->appointments->count() }})</h3>
                @forelse($patient->appointments as $appt)
                    <div class="border rounded p-3 mb-2 text-sm flex justify-between">
                        <span>{{ $appt->scheduled_at->format('d M Y H:i') }} — {{ ucfirst($appt->type) }}</span>
                        <span class="capitalize px-2 py-0.5 rounded text-xs
                            {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-700' : '' }}
                            {{ $appt->status === 'pending'   ? 'bg-yellow-100 text-yellow-700' : '' }}
                            {{ $appt->status === 'completed' ? 'bg-blue-100 text-blue-700' : '' }}
                            {{ $appt->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}">
                            {{ $appt->status }}
                        </span>
                    </div>
                @empty
                    <p class="text-gray-400 text-sm">No appointments yet.</p>
                @endforelse
            </div>

        </div>
    </div>
</x-sidebar-layout>