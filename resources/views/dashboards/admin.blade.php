<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Admin Dashboard') }}</h2>
    </x-slot>
    @section('page-title', __('Admin Dashboard'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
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
            </div>
            <div class="bg-surface border border-border rounded-lg p-6">
                <p class="text-text-secondary mb-4">{{ __('Welcome') }}, {{ auth()->user()->name }}</p>
                <a href="{{ route('admin.users.index') }}"
                   class="inline-block bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                    {{ __('Manage User Accounts') }}
                </a>
            </div>
        </div>
    </div>
</x-sidebar-layout>
