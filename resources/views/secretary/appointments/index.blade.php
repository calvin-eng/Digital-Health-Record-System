<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Appointments'))
    <x-slot name="header">
        <a href="{{ request()->fullUrl() }}" class="text-text-secondary px-4 py-2 text-sm hover:underline">{{ __('Refresh') }}</a>
        <a href="{{ route('secretary.appointments.create') }}"
           class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">+ {{ __('Appointments') }}</a>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-success-bg border border-success px-4 py-3 rounded text-success">{{ session('success') }}</div>
            @endif
            @include('partials.filters.appointment-filters')

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Date/Time') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Type') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('RCH Staff') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($appointments as $appt)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $appt->patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $appt->scheduled_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-sm capitalize text-text-secondary">{{ __($appt->type) }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $appt->rchUser?->name ?? __('Unassigned') }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $appt->status === 'confirmed' ? 'bg-success-bg text-success' : '' }}
                                    {{ $appt->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                                    {{ $appt->status === 'arrived'   ? 'bg-info-bg text-info' : '' }}
                                    {{ $appt->status === 'completed' ? 'bg-info-bg text-info' : '' }}
                                    {{ $appt->status === 'cancelled' ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ __(ucfirst($appt->status)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                 @if($appt->isArrived())
                                     <span class="text-xs text-text-muted">{{ __('Read-only') }}</span>
                                 @else
                                     <a href="{{ route('secretary.appointments.edit', $appt) }}" class="text-text-secondary hover:underline">{{ __('Edit') }}</a>
                                     <form action="{{ route('secretary.appointments.destroy', $appt) }}" method="POST" class="inline" onsubmit="return confirm('Remove this appointment?')">
                                         @csrf @method('DELETE')
                                         <button class="text-danger hover:underline">{{ __('Delete') }}</button>
                                     </form>
                                 @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-text-secondary">{{ __('No appointments booked.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $appointments->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
