<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'Edit Vaccination')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Vaccination — {{ $child->name }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('rch.children.vaccinations.update', [$child, $vaccination]) }}" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Vaccine Name *</label>
                            <input type="text" name="vaccine_name" value="{{ old('vaccine_name', $vaccination->vaccine_name) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date Given *</label>
                            <input type="date" name="date_given" value="{{ old('date_given', $vaccination->date_given->format('Y-m-d')) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Next Due Date</label>
                            <input type="date" name="next_due" value="{{ old('next_due', $vaccination->next_due?->format('Y-m-d')) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Batch Number</label>
                            <input type="text" name="batch_number" value="{{ old('batch_number', $vaccination->batch_number) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes', $vaccination->notes) }}</textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('rch.patients.show', $child->patient_id) }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-md dark:bg-green-500 dark:hover:bg-green-600">Update Vaccination</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>