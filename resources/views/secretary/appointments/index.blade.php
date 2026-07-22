<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Appointments'))
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Appointments') }}</h2>
            <a href="{{ route('secretary.appointments.create') }}"
               class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600">+ {{ __('Appointments') }}</a>
        </div>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Date/Time') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Type') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('RCH Staff') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($appointments as $appt)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $appt->patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $appt->scheduled_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-sm capitalize text-gray-600">{{ $appt->type }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $appt->rchUser?->name ?? __('Unassigned') }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-700' : '' }}
                                    {{ $appt->status === 'pending'   ? 'bg-yellow-100 text-yellow-700' : '' }}
                                    {{ $appt->status === 'completed' ? 'bg-blue-100 text-blue-700' : '' }}
                                    {{ $appt->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}">
                                    {{ $appt->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                <a href="{{ route('secretary.appointments.edit', $appt) }}" class="text-yellow-600 hover:underline dark:text-yellow-400">{{ __('Edit') }}</a>
                                <form action="{{ route('secretary.appointments.destroy', $appt) }}" method="POST" class="inline" onsubmit="return confirm('Remove this appointment?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline dark:text-red-400">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-gray-400">{{ __('No appointments booked.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $appointments->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>