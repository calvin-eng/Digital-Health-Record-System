<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', __('Admin Dashboard'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('partials.notifications')

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Total Patients') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $totalPatients }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Active Staff') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $activeStaff }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Appointments Today') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $todayAppointments }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('New Registrations (7d)') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $recentRegistrations }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Children Registered') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $childrenRegistered }}</p>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6">
                    <p class="text-sm text-text-secondary">{{ __('Active Maternal Cases') }}</p>
                    <p class="text-2xl font-bold text-text-primary">{{ $activeMaternalCases }}</p>
                </div>
            </div>

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                    <h2 class="font-semibold text-text-primary">{{ __('Recent Activity') }}</h2>
                    <a href="{{ route('admin.activity-logs.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                </div>
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('User') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Action') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">{{ __('Timestamp') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface">
                        @forelse($recentActivity as $log)
                        <tr class="border-b border-border h-10">
                            <td class="px-6 py-3 text-sm font-medium text-text-primary">{{ $log->causer?->name ?? __('System') }}</td>
                            <td class="px-6 py-3 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $log->event === 'created' ? 'bg-success-bg text-success' : '' }}
                                    {{ $log->event === 'updated' ? 'bg-info-bg text-info' : '' }}
                                    {{ $log->event === 'deleted' ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ $log->event ?? '—' }}
                                </span>
                                <span class="ml-2 text-text-secondary">{{ $log->description }}</span>
                            </td>
                            <td class="px-6 py-3 text-sm text-text-secondary whitespace-nowrap">{{ $log->created_at->format('M d, g:i A') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="px-6 py-8 text-center text-text-muted">{{ __('No activity yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-surface border border-border rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-border flex items-center justify-between">
                        <h2 class="font-semibold text-text-primary">{{ __('Staff Overview') }}</h2>
                        <a href="{{ route('admin.users.index') }}" class="text-sm text-primary hover:underline">{{ __('View all') }}</a>
                    </div>
                    <ul class="divide-y divide-border">
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-text-primary">{{ __('RCH Staff') }}</p>
                            <span class="text-sm font-semibold text-text-primary">{{ (int) ($staffByRole['rch'] ?? 0) }}</span>
                        </li>
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-text-primary">{{ __('Secretaries') }}</p>
                            <span class="text-sm font-semibold text-text-primary">{{ (int) ($staffByRole['secretary'] ?? 0) }}</span>
                        </li>
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-text-primary">{{ __('Active Staff') }}</p>
                            <span class="text-sm font-semibold text-success">{{ $activeStaff }}</span>
                        </li>
                    </ul>
                </div>

                <div class="bg-surface border border-border rounded-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-border">
                        <h2 class="font-semibold text-text-primary">{{ __('System Alerts') }}</h2>
                    </div>
                    <ul class="divide-y divide-border">
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-warning">{{ __('Overdue Vaccinations') }}</p>
                            <span class="text-sm font-semibold text-warning">{{ $overdueVaccinations }}</span>
                        </li>
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-info">{{ __('Pending Appointments') }}</p>
                            <span class="text-sm font-semibold text-info">{{ $pendingAppointments }}</span>
                        </li>
                        <li class="px-6 py-4 flex items-center justify-between">
                            <p class="text-sm font-medium text-warning">{{ __('Pending Change Requests') }}</p>
                            <span class="text-sm font-semibold text-warning">{{ $pendingChangeRequests }}</span>
                        </li>
                        @if($overdueVaccinations === 0 && $pendingAppointments === 0 && $pendingChangeRequests === 0)
                        <li class="px-6 py-8 text-center text-sm text-text-muted">{{ __('No alerts right now.') }}</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>