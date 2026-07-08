<x-sidebar-layout>
    <x-slot:sidebarLinks>
        @if(auth()->user()->role === 'admin')
            @include('partials.sidebar-admin')
        @elseif(auth()->user()->role === 'rch')
            @include('partials.sidebar-rch')
        @elseif(auth()->user()->role === 'secretary')
            @include('partials.sidebar-secretary')
        @endif
    </x-slot:sidebarLinks>
    @section('page-title', 'Wasifu Wangu')
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Avatar Card --}}
            <div class="bg-white shadow-sm rounded-lg p-6 text-center">
                @if(auth()->user()->avatar)
                    <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar"
                         class="w-24 h-24 rounded-full object-cover mx-auto">
                @else
                    <div class="w-24 h-24 rounded-full bg-teal-500 flex items-center justify-center text-white font-bold text-3xl mx-auto">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                @endif
                <h3 class="mt-4 font-semibold text-gray-800">{{ auth()->user()->name }}</h3>
                <p class="text-sm text-gray-500">{{ auth()->user()->email }}</p>

                <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="mt-4">
                    @csrf
                    <label class="block text-sm text-gray-600 mb-2">Badilisha Picha ya Wasifu</label>
                    <input type="file" name="avatar" accept="image/*" required
                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    @error('avatar') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    <button type="submit" class="mt-3 bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">Pakia</button>
                </form>
            </div>

            {{-- Info Card --}}
            <div class="md:col-span-2 bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 text-lg mb-4">Taarifa za Wasifu</h3>
                <form method="POST" action="{{ route('profile.update-info') }}">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Jina</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Barua pepe</label>
                            <input type="email" value="{{ auth()->user()->email }}" readonly disabled
                                   class="mt-1 block w-full rounded-md border-gray-200 bg-gray-50 shadow-sm text-gray-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Simu</label>
                            <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Jukumu</label>
                            <input type="text" value="{{ ucfirst(auth()->user()->role) }}" readonly disabled
                                   class="mt-1 block w-full rounded-md border-gray-200 bg-gray-50 shadow-sm text-gray-500">
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md text-sm hover:bg-blue-700">Hifadhi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>
