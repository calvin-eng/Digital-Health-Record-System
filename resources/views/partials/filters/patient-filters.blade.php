<form method="GET" action="{{ request()->url() }}" class="bg-surface border border-border rounded-lg p-4 mb-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div class="sm:col-span-2">
            <label for="q" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('Search') }}</label>
            <input type="text" id="q" name="q" value="{{ request('q') }}"
                   placeholder="{{ __('Name or registration number') }}"
                   class="w-full rounded-lg border border-border bg-surface sm:text-sm h-10 px-3">
        </div>
        <div>
            <label for="date_from" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('From') }}</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                   class="w-full rounded-lg border border-border bg-surface sm:text-sm h-10 px-3">
        </div>
        <div>
            <label for="date_to" class="block text-xs font-medium text-text-secondary uppercase mb-1">{{ __('To') }}</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                   class="w-full rounded-lg border border-border bg-surface sm:text-sm h-10 px-3">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                {{ __('Filter') }}
            </button>
            @if(request()->hasAny(['q', 'date_from', 'date_to']))
                <a href="{{ request()->url() }}" class="text-sm text-text-secondary hover:underline">{{ __('Clear') }}</a>
            @endif
        </div>
    </div>
</form>
