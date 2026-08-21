<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Change Requests'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-success-bg border border-success px-4 py-3 rounded text-success">{{ session('success') }}</div>
            @endif

            @include('partials.filters.change-request-filters')

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Current Date/Time') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Requested Date') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Reason') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($requests as $req)
                        @php
                            $reason = match ($req->reason) {
                                'cancel' => 'Cancel',
                                'reschedule_conflict' => 'Reschedule - Conflict',
                                'reschedule_distance' => 'Reschedule - Distance',
                                default => 'Other',
                            };
                        @endphp
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $req->appointment->patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $req->appointment->scheduled_at->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">
                                {{ $req->requested_date?->format('d M Y') ?? __('N/A') }}
                                @if($req->requested_time)<span class="block text-xs">{{ $req->requested_time }}</span>@endif
                            </td>
                            <td class="px-6 py-4 text-sm text-text-secondary">
                                {{ $reason }}
                                @if($req->reason === 'other' && $req->custom_reason)
                                    <span class="block text-xs text-text-secondary">{{ $req->custom_reason }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $req->status === 'approved' ? 'bg-success-bg text-success' : '' }}
                                    {{ $req->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                                    {{ $req->status === 'rejected'  ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ $req->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                @if($req->isPending())
                                    @php
                                        $approvalDateTime = $req->requested_date
                                            ? $req->requested_date->format('Y-m-d').'T'.($req->requested_time ?: $req->appointment->scheduled_at->format('H:i'))
                                            : $req->appointment->scheduled_at->format('Y-m-d\TH:i');
                                    @endphp
                                    <form action="{{ route('secretary.appointment-requests.approve', $req) }}" method="POST" class="inline-flex items-end gap-2 flex-wrap">
                                        @csrf
                                        <label class="block text-xs text-text-secondary">
                                            {{ __('Date/Time') }}
                                            <input type="datetime-local" name="scheduled_at" value="{{ $approvalDateTime }}" class="block rounded-md border-gray-300 shadow-sm sm:text-sm">
                                        </label>
                                        <label class="block text-xs text-text-secondary">
                                            {{ __('Secretary Comment') }}
                                            <textarea name="secretary_comment" rows="1" class="block rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="{{ __('Optional') }}"></textarea>
                                        </label>
                                        <button class="text-success hover:underline">{{ __('Approve') }}</button>
                                    </form>
                                    <form action="{{ route('secretary.appointment-requests.reject', $req) }}" method="POST" class="inline-flex items-end gap-2">
                                        @csrf
                                        <label class="block text-xs text-text-secondary">
                                            {{ __('Secretary Comment') }}
                                            <textarea name="secretary_comment" rows="1" class="block rounded-md border-gray-300 shadow-sm sm:text-sm" placeholder="{{ __('Optional') }}"></textarea>
                                        </label>
                                        <button class="text-danger hover:underline">{{ __('Reject') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">{{ $req->reviewedBy?->name ?? '—' }}</span>
                                    @if($req->secretary_comment)
                                        <span class="block text-xs text-text-secondary">{{ $req->secretary_comment }}</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-text-secondary">{{ __('No change requests.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $requests->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
