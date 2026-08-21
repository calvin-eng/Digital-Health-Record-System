<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Visit Suggestions'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-success-bg border border-success px-4 py-3 rounded text-success">{{ session('success') }}</div>
            @endif

            @include('partials.filters.visit-suggestion-filters')

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Visit Type') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Suggested Date') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Next Visit Interval') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Reason') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Suggested By') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($suggestions as $suggestion)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $suggestion->patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ __('patients.' . $suggestion->visit_type) }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $suggestion->suggested_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $suggestion->nextVisitIntervalLabel() ?? __('N/A') }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $suggestion->reason ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $suggestion->suggestedBy?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $suggestion->status === 'approved' ? 'bg-success-bg text-success' : '' }}
                                    {{ $suggestion->status === 'pending'   ? 'bg-warning-bg text-warning' : '' }}
                                    {{ $suggestion->status === 'rejected'  ? 'bg-danger-bg text-danger' : '' }}">
                                    {{ $suggestion->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm space-y-2">
                                @if($suggestion->isPending())
                                    <form action="{{ route('secretary.visit-suggestions.approve', $suggestion) }}" method="POST" class="flex items-end gap-2 flex-wrap">
                                        @csrf
                                        <div>
                                            <label class="block text-xs text-text-secondary mb-1">{{ __('Date/Time') }}</label>
                                            <input type="datetime-local" name="scheduled_at"
                                                value="{{ $suggestion->suggested_date->format('Y-m-d') }}T09:00"
                                                class="block rounded-md border-gray-300 shadow-sm sm:text-sm">
                                        </div>
                                        <button class="text-success hover:underline">{{ __('Approve') }}</button>
                                    </form>
                                    <form action="{{ route('secretary.visit-suggestions.reject', $suggestion) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Reject this visit suggestion?') }}')">
                                        @csrf
                                        <button class="text-danger hover:underline">{{ __('Reject') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">{{ $suggestion->reviewedBy?->name ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="px-6 py-8 text-center text-text-secondary">{{ __('No visit suggestions.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $suggestions->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
