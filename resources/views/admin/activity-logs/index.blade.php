<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', 'Activity Logs')
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-surface border border-border rounded-lg p-4 mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-text-secondary">Model Type</label>
                        <select name="model_type" class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10">
                            <option value="">All</option>
                            @foreach($modelTypes as $class => $label)
                                <option value="{{ $class }}" {{ request('model_type') === $class ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary">Causer</label>
                        <select name="causer_id" class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10">
                            <option value="">All</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ request('causer_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary">From</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}"
                               class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-text-secondary">To</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}"
                               class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10">
                    </div>
                    <div class="md:col-span-4 flex gap-2">
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-primary hover:bg-primary-dark rounded-md">Filter</button>
                        <a href="{{ route('admin.activity-logs.index') }}" class="px-4 py-2 text-sm text-text-secondary bg-surface border border-border hover:bg-surface rounded-md">Clear</a>
                    </div>
                </form>
            </div>

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Causer</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($logs as $log)
                        <tr>
                            <td class="px-6 py-4 text-sm text-text-secondary whitespace-nowrap">{{ $log->created_at->format('M d, Y g:i A') }}</td>
                            <td class="px-6 py-4 text-sm whitespace-nowrap">
                                @if($log->event === 'created')
                                    <span class="px-2 py-0.5 rounded text-xs bg-success-bg text-success">Created</span>
                                @elseif($log->event === 'updated')
                                    <span class="px-2 py-0.5 rounded text-xs bg-info-bg text-info">Updated</span>
                                @elseif($log->event === 'deleted')
                                    <span class="px-2 py-0.5 rounded text-xs bg-danger-bg text-danger">Deleted</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs bg-surface text-text-secondary">{{ $log->event ?? '—' }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $modelTypes[$log->subject_type] ?? class_basename($log->subject_type) }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate">{{ $log->description }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $log->causer?->name ?? 'System' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">No activity logs found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $logs->appends(request()->query())->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
