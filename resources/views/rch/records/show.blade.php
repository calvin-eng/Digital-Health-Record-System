<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'Maternal Record')
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Visit Date</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->visit_date->format('M d, Y') }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Visit Type</label>
                        <p class="mt-1 text-sm text-gray-900">
                            {{ __('patients.' . $record->visit_type) }}
                            @if($patient->patient_category === 'postnatal' && $record->visit_type === 'antenatal')
                                ({{ __('Past') }})
                            @endif
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Gestation Weeks</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->gestation_weeks ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Weight (kg)</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->weight_kg ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Blood Pressure</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->blood_pressure ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Hemoglobin</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->hemoglobin ?? '--' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Diagnosis</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->diagnosis ?? '--' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Treatment</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->treatment ?? '--' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $record->notes ?? '--' }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t">
                    <a href="{{ route('rch.patients.show', $patient) }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Back to Patient</a>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
