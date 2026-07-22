<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', 'Vaccination Record')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Vaccination Record — {{ $child->name }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Vaccine Name</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->vaccine_name }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date Given</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->date_given->format('M d, Y') }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Dose Number</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->dose_number ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Next Due Date</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->next_due?->format('M d, Y') ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Batch Number</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->batch_number ?? '--' }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Administered By</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->rchUser?->name ?? '--' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <p class="mt-1 text-sm text-gray-900">{{ $vaccination->notes ?? '--' }}</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6 pt-4 border-t">
                    <a href="{{ route('rch.children.show', $child) }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Back to Child</a>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
