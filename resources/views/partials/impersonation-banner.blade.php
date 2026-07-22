@if(session('impersonator'))
    <div class="bg-yellow-500 text-yellow-900 px-4 py-2 text-sm flex items-center justify-between">
        <span>
            <strong>Impersonating:</strong> {{ auth()->user()->name }}
            <span class="opacity-75">({{ ucfirst(auth()->user()->role) }})</span>
        </span>
        <form method="POST" action="{{ route('admin.impersonate.leave') }}" class="inline">
            @csrf
            <button class="ml-4 bg-yellow-700 text-white px-3 py-1 rounded text-xs hover:bg-yellow-800 transition">
                &larr; Return to Admin
            </button>
        </form>
    </div>
@endif
