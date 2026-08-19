<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Register New Patient'))
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">

                @if($errors->any())
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                        <ul class="list-disc list-inside text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('secretary.patients.store') }}" method="POST" class="space-y-4"
                      x-data="{ category: '{{ old('patient_category', 'antenatal') }}' }">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Full Name') }} *</label>
                            <input type="text" name="name" value="{{ old('name') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Date of Birth') }} *</label>
                            <input type="date" name="dob" value="{{ old('dob') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Gender') }} *</label>
                            <select name="gender" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="">{{ __('-- Select --') }}</option>
                                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>{{ __('patients.female') }}</option>
                                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>{{ __('patients.male') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Patient Category') }} *</label>
                            <select name="patient_category" x-model="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                <option value="antenatal" {{ old('patient_category', 'antenatal') === 'antenatal' ? 'selected' : '' }}>{{ __('patients.antenatal') }}</option>
                                <option value="postnatal" {{ old('patient_category') === 'postnatal' ? 'selected' : '' }}>{{ __('patients.postnatal') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Phone') }}</label>
                            <input type="text" name="phone" value="{{ old('phone') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Next of Kin') }}</label>
                            <input type="text" name="next_of_kin" value="{{ old('next_of_kin') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Next of Kin Phone') }}</label>
                            <input type="text" name="next_of_kin_phone" value="{{ old('next_of_kin_phone') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Address') }}</label>
                        <textarea name="address" rows="2"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Medical Notes') }}</label>
                        <textarea name="medical_notes" rows="3"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">{{ old('medical_notes') }}</textarea>
                    </div>

                    {{-- Child details, revealed only when registering a postnatal patient --}}
                    <div x-show="category === 'postnatal'"
                         @if(old('patient_category') !== 'postnatal') style="display: none;" @endif
                         class="border-t border-gray-200 pt-4 space-y-4">
                        <div>
                            <h3 class="text-lg font-medium text-text-primary">{{ __('Child Details') }}</h3>
                            <p class="text-sm text-text-secondary mt-1">{{ __('The child is registered together with the mother to complete the postnatal registration.') }}</p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __("Child's Name") }} *</label>
                                <input type="text" name="child_name" value="{{ old('child_name') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('Date of Birth') }} *</label>
                                <input type="date" name="child_dob" value="{{ old('child_dob') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('Gender') }} *</label>
                                <select name="child_gender" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                                    <option value="male"   {{ old('child_gender') === 'male'   ? 'selected' : '' }}>{{ __('patients.male') }}</option>
                                    <option value="female" {{ old('child_gender') === 'female' ? 'selected' : '' }}>{{ __('patients.female') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">{{ __('Birth Weight (kg)') }}</label>
                                <input type="number" step="0.01" name="child_birth_weight_kg" value="{{ old('child_birth_weight_kg') }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Notes') }}</label>
                            <textarea name="child_notes" rows="2"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">{{ old('child_notes') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <a href="{{ route('secretary.patients.index') }}"
                           class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">{{ __('Cancel') }}</a>
                        <button type="submit"
                            class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">{{ __('Register Patient') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>