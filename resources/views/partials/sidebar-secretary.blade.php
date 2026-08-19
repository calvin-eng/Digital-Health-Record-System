<a href="{{ route('secretary.dashboard') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.dashboard') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
    <span>{{ __('Dashboard') }}</span>
</a>
<a href="{{ route('secretary.patients.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.patients.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
    <span>{{ __('Patients') }}</span>
</a>
<a href="{{ route('secretary.appointments.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.appointments.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    <span>{{ __('Appointments') }}</span>
</a>
<a href="{{ route('secretary.appointment-requests.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.appointment-requests.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    <span>{{ __('Change Requests') }}</span>
</a>
<a href="{{ route('secretary.clinic-requests.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.clinic-requests.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
    <span>{{ __('Clinic Requests') }}</span>
</a>
<a href="{{ route('secretary.visit-suggestions.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.visit-suggestions.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    <span>{{ __('Visit Suggestions') }}</span>
</a>
<a href="{{ route('secretary.clinic-due.index') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.clinic-due.*') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
    <span>{{ __('Children Due') }}</span>
</a>
<a href="{{ route('secretary.patients.create') }}" class="flex items-center gap-3 px-3 h-10 text-sm {{ request()->routeIs('secretary.patients.create') ? 'bg-primary-tint text-primary border-l-4 border-primary pl-2' : 'text-text-secondary hover:bg-primary-tint hover:text-primary' }}">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
    <span>{{ __('Register Patient') }}</span>
</a>
