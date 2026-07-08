<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin Dashboard</h2>
    </x-slot>
    @section('page-title', 'Admin Dashboard')
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Total Patients</p>
                    <p class="text-2xl font-bold text-gray-900">{{ \App\Models\Patient::count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">RCH Staff</p>
                    <p class="text-2xl font-bold text-gray-900">{{ \App\Models\User::where('role', 'rch')->count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Appointments Today</p>
                    <p class="text-2xl font-bold text-gray-900">{{ \App\Models\Appointment::whereDate('scheduled_at', today())->count() }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Registered Parents</p>
                    <p class="text-2xl font-bold text-gray-900">{{ \App\Models\User::where('role', 'parent')->count() }}</p>
                </div>
            </div>
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-gray-600 mb-4">Welcome, {{ auth()->user()->name }}</p>
                <a href="{{ route('admin.users.index') }}"
                   class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">
                    Manage User Accounts
                </a>
            </div>
        </div>
    </div>
</x-sidebar-layout>
