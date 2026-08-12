<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'My Appointments')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Appointments</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            @include('partials.filters.appointment-filters')

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date/Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Update</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($appointments as $appt)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $appt->patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $appt->scheduled_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-sm capitalize text-gray-600">{{ $appt->type }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-700' : '' }}
                                    {{ $appt->status === 'pending'   ? 'bg-yellow-100 text-yellow-700' : '' }}
                                    {{ $appt->status === 'completed' ? 'bg-blue-100 text-blue-700' : '' }}
                                    {{ $appt->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}">
                                    {{ $appt->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <form action="{{ route('rch.appointments.update', $appt) }}" method="POST" class="flex gap-2">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm text-xs">
                                        <option value="pending"   {{ $appt->status === 'pending'   ? 'selected' : '' }}>Pending</option>
                                        <option value="confirmed" {{ $appt->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                        <option value="completed" {{ $appt->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ $appt->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">No appointments assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $appointments->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>