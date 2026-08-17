@php
    $unread = auth()->user()->unreadNotifications;
@endphp

@if($unread->count())
<div class="bg-surface border border-border rounded-lg p-6 mb-6">
    <div class="flex justify-between items-center mb-3">
        <h3 class="text-lg font-medium text-text-primary">Notifications ({{ $unread->count() }})</h3>
        <form action="{{ route('notifications.read') }}" method="POST">
            @csrf
            <button class="text-sm text-text-secondary hover:underline">Mark all as read</button>
        </form>
    </div>
    <div class="space-y-2">
        @foreach($unread as $notification)
        <div class="border-l-4 {{ $notification->data['type'] === 'vaccination_due' ? 'border-warning' : 'border-info' }} pl-3 py-2 text-sm text-text-primary bg-surface">
            {{ $notification->data['message'] }}
        </div>
        @endforeach
    </div>
</div>
@endif