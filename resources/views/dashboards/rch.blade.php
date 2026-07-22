<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
    @section('page-title', __('RCH Dashboard'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('partials.notifications')
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-gray-600 mb-4">{{ __('Welcome') }}, {{ auth()->user()->name }}</p>
                <a href="{{ route('rch.patients.index') }}"
                    class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">
                    {{ __('Patients') }}
                </a>
                <a href="{{ route('rch.appointments.index') }}"
                    class="inline-block bg-green-600 text-white px-4 py-2 rounded-md text-sm hover:bg-green-700 ml-2">
                    {{ __('Appointments') }}
                </a>
            </div>
        </div>
    </div>
</x-sidebar-layout>
