<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'Add Maternal Record')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Add Maternal Record — {{ $patient->name }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if($errors->any())
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                        <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                <form action="{{ route('rch.patients.records.store', $patient) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Visit Date *</label>
                            <input type="date" name="visit_date" value="{{ old('visit_date', date('Y-m-d')) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Visit Type *</label>
                            <select name="visit_type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                <option value="antenatal"  {{ old('visit_type') === 'antenatal'  ? 'selected' : '' }}>Antenatal</option>
                                <option value="postnatal"  {{ old('visit_type') === 'postnatal'  ? 'selected' : '' }}>Postnatal</option>
                                <option value="general"    {{ old('visit_type') === 'general'    ? 'selected' : '' }}>General</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Gestation Weeks</label>
                            <input type="number" name="gestation_weeks" value="{{ old('gestation_weeks') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Weight (kg)</label>
                            <input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Blood Pressure</label>
                            <input type="text" name="blood_pressure" value="{{ old('blood_pressure') }}" placeholder="e.g. 120/80"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Hemoglobin</label>
                            <input type="text" name="hemoglobin" value="{{ old('hemoglobin') }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Diagnosis</label>
                        <textarea name="diagnosis" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('diagnosis') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Treatment</label>
                        <textarea name="treatment" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('treatment') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('rch.patients.show', $patient) }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">Save Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>