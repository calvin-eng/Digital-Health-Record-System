<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Add Child'))
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                @if(session('info'))
                    <div class="mb-4 rounded-md bg-info-bg text-info px-4 py-3 text-sm">{{ session('info') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form action="{{ route('secretary.patients.children.store', $patient) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Child's Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm @error('name') border-red-500 @enderror">
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date of Birth *</label>
                            <input type="date" name="dob" value="{{ old('dob') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm @error('dob') border-red-500 @enderror">
                            @error('dob') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Gender') }} *</label>
                            <select name="gender" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm @error('gender') border-red-500 @enderror">
                                <option value="male"   {{ old('gender') === 'male'   ? 'selected' : '' }}>{{ __('patients.male') }}</option>
                                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>{{ __('patients.female') }}</option>
                            </select>
                            @error('gender') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Birth Weight (kg)</label>
                            <input type="number" step="0.01" name="birth_weight_kg" value="{{ old('birth_weight_kg') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm @error('birth_weight_kg') border-red-500 @enderror">
                            @error('birth_weight_kg') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm @error('notes') border-red-500 @enderror">{{ old('notes') }}</textarea>
                        @error('notes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('secretary.patients.show', $patient) }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">Save Child</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>