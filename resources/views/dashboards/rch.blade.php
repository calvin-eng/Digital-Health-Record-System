<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
    @section('page-title', __('RCH Dashboard'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('partials.notifications')

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Total Patients') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $totalPatients }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __("Today's Appointments") }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $todayAppointments }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Pending') }}</p>
                    <p class="text-2xl font-bold text-warning">{{ $pendingAppointments }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Active Maternal Cases') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $activeMaternalCases }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Children Registered') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $childrenRegistered }}</p>
                </div>
            </div>

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                    <h2 class="font-semibold text-text-primary">{{ __("Today's Appointments") }}</h2>
                    <a href="{{ route('rch.appointments.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                </div>
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Time') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Type') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface">
                        @forelse($todayWorklist as $appt)
                        <tr class="border-b border-border h-10">
                            <td class="px-6 py-3 text-sm font-medium text-text-primary">{{ $appt->patient?->name }}</td>
                            <td class="px-6 py-3 text-sm text-text-secondary">{{ $appt->scheduled_at->format('H:i') }}</td>
                            <td class="px-6 py-3 text-sm capitalize text-text-secondary">{{ __($appt->type) }}</td>
                            <td class="px-6 py-3 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $appt->status === 'confirmed' ? 'bg-success-bg text-success' : '' }}
                                    {{ $appt->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                                    {{ $appt->status === 'arrived'   ? 'bg-info-bg text-info' : '' }}
                                    {{ $appt->status === 'completed' ? 'bg-info-bg text-info' : '' }}
                                    {{ $appt->status === 'cancelled' ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ __(ucfirst($appt->status)) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-text-muted">{{ __('No appointments today.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-surface border border-border rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                        <h2 class="font-semibold text-text-primary">{{ __('Recent Patients') }}</h2>
                        <a href="{{ route('rch.patients.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                    </div>
                    <ul class="divide-y divide-border">
                        @forelse($recentPatients as $patient)
                        <li class="px-6 py-4">
                            <p class="text-sm font-medium text-text-primary">{{ $patient->name }}</p>
                            <p class="text-xs text-text-muted">{{ $patient->reg_number }} &middot; {{ __('Registered on') }} {{ $patient->created_at->format('d M Y') }}</p>
                        </li>
                        @empty
                        <li class="px-6 py-8 text-center text-text-muted">{{ __('No recent patients.') }}</li>
                        @endforelse
                    </ul>
                </div>

                <div class="bg-surface border border-border rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-border">
                        <h2 class="font-semibold text-text-primary">{{ __('Alerts') }}</h2>
                    </div>
                    <ul class="divide-y divide-border">
                        @if($overdueVaccinations->isNotEmpty() || $missedAppointments->isNotEmpty())
                            @foreach($overdueVaccinations as $vaccination)
                            <li class="px-6 py-4">
                                <p class="text-sm font-medium text-warning">{{ __('Overdue Vaccinations') }}</p>
                                <p class="text-xs text-text-muted">{{ $vaccination->child?->patient?->name ?? __('N/A') }} &middot; {{ __('due on') }} {{ $vaccination->next_due->format('d M Y') }}</p>
                            </li>
                            @endforeach
                            @foreach($missedAppointments as $appt)
                            <li class="px-6 py-4">
                                <p class="text-sm font-medium text-danger">{{ __('Missed Appointments') }}</p>
                                <p class="text-xs text-text-muted">{{ $appt->patient?->name ?? __('N/A') }} &middot; {{ $appt->scheduled_at->format('d M Y, H:i') }}</p>
                            </li>
                            @endforeach
                        @else
                            <li class="px-6 py-8 text-center text-text-muted">{{ __('No alerts right now.') }}</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
