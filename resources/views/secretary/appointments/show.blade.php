<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', 'Appointment Details')
    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Patient</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $appointment->patient->name }} ({{ $appointment->patient->reg_number }})</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Assigned RCH Staff</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $appointment->rchUser?->name ?? 'Unassigned' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Scheduled At</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $appointment->scheduled_at->format('M d, Y g:i A') }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Type</label>
                        <p class="mt-1 text-sm text-gray-900">{{ __($appointment->type) }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <p class="mt-1 text-sm text-gray-900">{{ ucfirst($appointment->status) }}</p>
                    </div>
                    @php
                        $localizedNotes = app()->getLocale() === 'sw'
                            ? ($appointment->notes_sw ?: $appointment->notes_en ?: $appointment->notes)
                            : ($appointment->notes_en ?: $appointment->notes_sw ?: $appointment->notes);
                    @endphp
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Notes') }}</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $localizedNotes ?? '--' }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t">
                    <a href="{{ route('secretary.appointments.index') }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Back to Appointments</a>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
