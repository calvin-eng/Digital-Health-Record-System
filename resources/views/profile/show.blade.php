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
    @section('page-title', __('Profile'))
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Avatar Card --}}
            <div class="bg-surface border border-border rounded-lg p-6 text-center">
                @if(auth()->user()->avatar)
                    <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Avatar"
                         class="w-24 h-24 rounded-full object-cover mx-auto">
                @else
                    <div class="w-24 h-24 rounded-full bg-secondary flex items-center justify-center text-white font-bold text-3xl mx-auto">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                @endif
                <h3 class="mt-4 font-semibold text-text-primary">{{ auth()->user()->name }}</h3>
                <p class="text-sm text-text-secondary">{{ auth()->user()->email }}</p>

                <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="mt-4">
                    @csrf
                    <label class="block text-sm text-text-secondary mb-2">{{ __('Change Profile Photo') }}</label>
                    <input type="file" name="avatar" accept="image/*" required
                           class="block w-full text-sm text-text-secondary file:mr-4 file:py-2 file:px-4 file:rounded-md file:border file:border-border file:text-sm file:font-semibold file:bg-surface file:text-text-secondary hover:file:bg-surface">
                    @error('avatar') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    <button type="submit" class="mt-3 bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">{{ __('Upload') }}</button>
                </form>
            </div>

            {{-- Info Card --}}
            <div class="md:col-span-2 bg-surface border border-border rounded-lg p-6">
                <h3 class="font-semibold text-text-primary text-lg mb-4">{{ __('Profile Information') }}</h3>
                <form method="POST" action="{{ route('profile.update-info') }}">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-secondary">{{ __('Name') }}</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                                   class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10 px-3">
                            @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-secondary">{{ __('Email') }}</label>
                            <input type="email" value="{{ auth()->user()->email }}" readonly disabled
                                   class="mt-1 block w-full rounded-lg border border-border bg-surface shadow-sm text-text-secondary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-secondary">{{ __('Phone') }}</label>
                            <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}"
                                   class="mt-1 block w-full rounded-lg border border-border bg-surface sm:text-sm h-10 px-3">
                            @error('phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-secondary">{{ __('Role') }}</label>
                            <input type="text" value="{{ ucfirst(auth()->user()->role) }}" readonly disabled
                                   class="mt-1 block w-full rounded-lg border border-border bg-surface shadow-sm text-text-secondary">
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="bg-primary text-white px-6 py-2 rounded-md text-sm hover:bg-primary-dark">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>
