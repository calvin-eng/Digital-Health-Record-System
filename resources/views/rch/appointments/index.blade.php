<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'My Appointments')
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            <div class="mb-4 flex justify-end">
                <a href="{{ request()->fullUrl() }}" class="text-sm text-primary hover:underline">{{ __('Refresh') }}</a>
            </div>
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
                            <td class="px-6 py-3 text-sm">
                                @if($appt->isArrived())
                                    @php($visitOptions = $nextVisitOptions[$appt->id] ?? [])
                                    <form action="{{ route('rch.appointments.update', $appt) }}" method="POST" class="flex gap-2 items-center flex-wrap">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="completed">
                                        @if($visitOptions)
                                            <select name="next_visit_interval" required class="rounded-md border border-border bg-surface text-xs px-2 py-1">
                                                <option value="">{{ __('Select next visit') }}</option>
                                                @foreach($visitOptions as $option)
                                                    <option value="{{ $option['value'] }}">
                                                        {{ $option['label'] }} ({{ $option['date']->format('d M Y') }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <button type="submit" class="text-success hover:underline text-xs">{{ __('Complete') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-text-muted">{{ __('Read-only') }}</span>
                                @endif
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
