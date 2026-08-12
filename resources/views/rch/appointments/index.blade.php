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

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-surface sticky top-0">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">Date/Time</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-text-secondary uppercase">Update</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface">
                        @forelse($appointments as $appt)
                        <tr class="border-b border-border h-10">
                            <td class="px-6 py-3 text-sm font-medium text-text-primary">{{ $appt->patient->name }}</td>
                            <td class="px-6 py-3 text-sm text-text-secondary">{{ $appt->scheduled_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-3 text-sm capitalize text-text-secondary">{{ $appt->type }}</td>
                            <td class="px-6 py-3 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs font-semibold
                                    {{ $appt->status === 'confirmed' ? 'bg-success-bg text-success' : '' }}
                                    {{ $appt->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                                    {{ $appt->status === 'completed' ? 'bg-info-bg text-info' : '' }}
                                    {{ $appt->status === 'cancelled' ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ $appt->status }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-sm">
                                <form action="{{ route('rch.appointments.update', $appt) }}" method="POST" class="flex gap-2">
                                    @csrf @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" class="rounded-md border border-border bg-surface text-xs px-2 py-1">
                                        <option value="pending"   {{ $appt->status === 'pending'   ? 'selected' : '' }}>Pending</option>
                                        <option value="confirmed" {{ $appt->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                        <option value="completed" {{ $appt->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ $appt->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-text-muted">No appointments assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $appointments->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>