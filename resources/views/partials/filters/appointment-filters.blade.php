<form method="GET" action="{{ request()->url() }}" class="bg-surface border border-border rounded-lg p-4 mb-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label for="patient" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Patient') }}</label>
            <input type="text" id="patient" name="patient" value="{{ request('patient') }}"
                   placeholder="{{ __('Search by patient name') }}"
                   class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
        </div>
        <div>
            <label for="status" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Status') }}</label>
            <select id="status" name="status" class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
                <option value="">{{ __('All statuses') }}</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>{{ __('Confirmed') }}</option>
                <option value="arrived" {{ request('status') === 'arrived' ? 'selected' : '' }}>{{ __('Arrived') }}</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>{{ __('Completed') }}</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
            </select>
        </div>
        <div>
            <label for="date_from" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('From') }}</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                   class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
        </div>
        <div>
            <label for="date_to" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('To') }}</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                   class="w-full rounded-md border border-border bg-surface sm:text-sm px-3 py-2">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                {{ __('Filter') }}
            </button>
            @if(request()->hasAny(['patient', 'status', 'date_from', 'date_to']))
                <a href="{{ request()->url() }}" class="text-sm text-text-secondary hover:underline">{{ __('Clear') }}</a>
            @endif
        </div>
    </div>
</form>
