<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', __('Patients'))
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Patients') }}</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Reg No.') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Age') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Phone') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($patients as $patient)
                        <tr>
                            <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $patient->reg_number }}</td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $patient->age() }} yrs</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $patient->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('rch.patients.show', $patient) }}" class="text-blue-600 hover:underline dark:text-blue-400">{{ __('View') }}</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-400">{{ __('No patients found.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $patients->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>