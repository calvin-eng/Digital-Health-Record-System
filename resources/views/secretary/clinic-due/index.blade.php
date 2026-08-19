<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Children Due for Clinic'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" action="{{ request()->url() }}" class="bg-surface border border-border rounded-lg p-4 mb-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label for="q" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Search') }}</label>
                        <input type="text" id="q" name="q" value="{{ request('q') }}"
                               placeholder="{{ __('Child or patient name') }}"
                               class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
                    </div>
                    <div>
                        <label for="category" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Category') }}</label>
                        <select id="category" name="category" class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
                            <option value="all" {{ request('category') === 'all' || ! request('category') ? 'selected' : '' }}>{{ __('All categories') }}</option>
                            <option value="vaccination" {{ request('category') === 'vaccination' ? 'selected' : '' }}>{{ __('Vaccination') }}</option>
                            <option value="vitamin" {{ request('category') === 'vitamin' ? 'selected' : '' }}>{{ __('Vitamin A') }}</option>
                            <option value="deworming" {{ request('category') === 'deworming' ? 'selected' : '' }}>{{ __('Deworming') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Status') }}</label>
                        <select id="status" name="status" class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
                            <option value="all" {{ request('status') === 'all' || ! request('status') ? 'selected' : '' }}>{{ __('All statuses') }}</option>
                            <option value="due" {{ request('status') === 'due' ? 'selected' : '' }}>{{ __('Due') }}</option>
                            <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>{{ __('Overdue') }}</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                            {{ __('Filter') }}
                        </button>
                        @if(request()->hasAny(['q', 'category', 'status']))
                            <a href="{{ request()->url() }}" class="text-sm text-text-secondary hover:underline">{{ __('Clear') }}</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Child') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Patient') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Category') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Item') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Due Date') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($rows as $row)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $row['child_name'] }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">
                                {{ $row['patient_name'] }}
                                @if($row['patient_reg_number'])
                                    <span class="text-text-muted">({{ $row['patient_reg_number'] }})</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <span class="capitalize px-2 py-0.5 rounded text-xs
                                    {{ $row['category'] === 'vaccination' ? 'bg-info-bg text-info' : '' }}
                                    {{ $row['category'] === 'vitamin' ? 'bg-success-bg text-success' : '' }}
                                    {{ $row['category'] === 'deworming' ? 'bg-warning-bg text-warning' : '' }}">
                                    {{ $row['category'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-text-primary">
                                {{ $row['item'] }}
                                @if($row['detail'])
                                    <span class="text-xs text-text-muted">({{ $row['detail'] }})</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ \Illuminate\Support\Carbon::parse($row['due_date'])->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($row['overdue'])
                                    <span class="px-2 py-0.5 rounded text-xs bg-danger-bg text-danger">{{ __('Overdue') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs bg-warning-bg text-warning">{{ __('Due') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm">
                                @if($row['bookable'])
                                    <a href="{{ route('secretary.appointments.create', ['patient_id' => $row['patient_id'], 'type' => 'vaccination']) }}"
                                       class="bg-primary text-white px-3 py-1.5 rounded-md text-xs hover:bg-primary-dark">
                                        {{ __('Book Appointment') }}
                                    </a>
                                @else
                                    <span class="text-text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-text-secondary">{{ __('No children due for clinic.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $rows->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>