@php
    $unread = auth()->user()->unreadNotifications;
@endphp

@if($unread->count())
<div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
    <div class="flex justify-between items-center mb-3">
        <h3 class="text-lg font-medium text-gray-900">Notifications ({{ $unread->count() }})</h3>
        <form action="{{ route('notifications.read') }}" method="POST">
            @csrf
            <button class="text-sm text-blue-600 hover:underline">Mark all as read</button>
        </form>
    </div>
    <div class="space-y-2">
        @foreach($unread as $notification)
        <div class="border-l-4 {{ $notification->data['type'] === 'vaccination_due' ? 'border-amber-400' : 'border-blue-400' }} pl-3 py-2 text-sm text-gray-700 bg-gray-50">
            {{ $notification->data['message'] }}
        </div>
        @endforeach
    </div>
</div>
@endif