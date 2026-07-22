<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Parent Dashboard') }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('partials.notifications')
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-gray-600 mb-4">{{ __('Welcome') }}, {{ auth()->user()->name }}</p>
                <a href="{{ route('parent.records') }}"
                   class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">{{ __('My Health Records') }}</a>
                <a href="{{ route('parent.appointments') }}"
                   class="inline-block bg-green-600 text-white px-4 py-2 rounded-md text-sm hover:bg-green-700 ml-2">{{ __('My Appointments') }}</a>
            </div>
        </div>
    </div>
</x-app-layout>