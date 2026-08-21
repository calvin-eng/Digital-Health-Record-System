<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Secretary Dashboard'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('partials.notifications')

            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Total Patients') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $totalPatients }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __("Today's Appointments") }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $todayAppointments }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Pending Change Requests') }}</p>
                    <p class="text-2xl font-bold text-warning">{{ $pendingChangeRequests }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('New Registrations Today') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $newRegistrationsToday }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Pending Appointments') }}</p>
                    <p class="text-2xl font-bold text-info">{{ $pendingAppointments }}</p>
                </div>
                <a href="{{ route('secretary.clinic-due.index') }}" class="bg-surface border border-border hover:border-primary rounded-lg p-6 transition-colors">
                    <p class="text-sm text-text-secondary">{{ __('Children Due for Clinic') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $clinicDueCount }}</p>
                    <p class="text-xs {{ $clinicOverdueCount > 0 ? 'text-danger' : 'text-text-muted' }}">{{ $clinicOverdueCount }} {{ __('Overdue') }}</p>
                </a>
            </div>

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                    <h2 class="font-semibold text-text-primary">{{ __("Today's Appointments") }}</h2>
                    <a href="{{ route('secretary.appointments.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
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
                        <h2 class="font-semibold text-text-primary">{{ __('Recent Registrations') }}</h2>
                        <a href="{{ route('secretary.patients.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                    </div>
                    <ul class="divide-y divide-border">
                        @forelse($recentRegistrations as $patient)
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
                    <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                        <h2 class="font-semibold text-text-primary">{{ __('Pending Change Requests') }}</h2>
                        <a href="{{ route('secretary.appointment-requests.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                    </div>
                    <ul class="divide-y divide-border">
                        @forelse($pendingRequests as $req)
                        @php
                            $reason = match ($req->reason) {
                                'cancel' => 'Cancel',
                                'reschedule_conflict' => 'Reschedule - Conflict',
                                'reschedule_distance' => 'Reschedule - Distance',
                                default => 'Other',
                            };
                        @endphp
                        <li class="px-6 py-4">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-medium text-text-primary">{{ $req->appointment->patient->name }}</p>
                                <span class="capitalize px-2 py-0.5 rounded text-xs bg-warning-bg text-warning">{{ $req->status }}</span>
                            </div>
                            <p class="text-xs text-text-muted mt-1">
                                {{ $reason }} &middot; {{ __('requested for') }} {{ $req->requested_date?->format('d M Y') ?? __('N/A') }}
                                @if($req->requested_time) {{ __('at') }} {{ $req->requested_time }} @endif
                            </p>
                            <div class="mt-2 space-x-3">
                                @php
                                    $approvalDateTime = $req->requested_date
                                        ? $req->requested_date->format('Y-m-d').'T'.($req->requested_time ?: $req->appointment->scheduled_at->format('H:i'))
                                        : $req->appointment->scheduled_at->format('Y-m-d\TH:i');
                                @endphp
                                <form action="{{ route('secretary.appointment-requests.approve', $req) }}" method="POST" class="inline-flex items-end gap-2 flex-wrap">
                                    @csrf
                                    <input type="datetime-local" name="scheduled_at" value="{{ $approvalDateTime }}" class="rounded-md border-gray-300 shadow-sm text-xs">
                                    <input type="text" name="secretary_comment" placeholder="{{ __('Optional') }} {{ __('Secretary Comment') }}" class="rounded-md border-gray-300 shadow-sm text-xs">
                                    <button class="text-xs text-success hover:underline font-semibold">{{ __('Approve') }}</button>
                                </form>
                                <form action="{{ route('secretary.appointment-requests.reject', $req) }}" method="POST" class="inline-flex items-end gap-2">
                                    @csrf
                                    <input type="text" name="secretary_comment" placeholder="{{ __('Optional') }} {{ __('Secretary Comment') }}" class="rounded-md border-gray-300 shadow-sm text-xs">
                                    <button class="text-xs text-danger hover:underline font-semibold">{{ __('Reject') }}</button>
                                </form>
                            </div>
                        </li>
                        @empty
                        <li class="px-6 py-8 text-center text-text-muted">{{ __('No pending change requests.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
