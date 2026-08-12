<a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('admin.dashboard') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
    <span>{{ __('Dashboard') }}</span>
</a>
<a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('admin.users.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/></svg>
    <span>{{ __('Users') }}</span>
</a>
<a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('admin.reports.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    <span>{{ __('Reports') }}</span>
</a>
