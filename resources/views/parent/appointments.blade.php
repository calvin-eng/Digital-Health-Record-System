<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">My Appointments</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                @forelse($appointments as $appt)
                <div class="border rounded p-4 mb-3 text-sm flex justify-between items-center">
                    <div>
                        <span class="font-medium">{{ $appt->scheduled_at->format('d M Y, H:i') }}</span>
                        <span class="ml-2 capitalize text-gray-500">{{ __($appt->type) }}</span>
                    </div>
                    <span class="capitalize px-2 py-0.5 rounded text-xs
                        {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-700' : '' }}
                        {{ $appt->status === 'pending'   ? 'bg-yellow-100 text-yellow-700' : '' }}
                        {{ $appt->status === 'arrived'   ? 'bg-blue-100 text-blue-700' : '' }}
                        {{ $appt->status === 'completed' ? 'bg-blue-100 text-blue-700' : '' }}
                        {{ $appt->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}">
                        {{ __(ucfirst($appt->status)) }}
                    </span>
                </div>
                @empty
                <p class="text-gray-400 text-sm">No appointments scheduled.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
