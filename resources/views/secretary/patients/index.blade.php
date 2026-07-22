<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Patients'))
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Patients') }}</h2>
            <a href="{{ route('secretary.patients.create') }}"
               class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600">
                + {{ __('Register Patient') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Reg No.') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('DOB') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Gender') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Phone') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($patients as $patient)
                        <tr>
                            <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $patient->reg_number }}</td>
                            <td class="px-6 py-4 text-sm text-gray-900 font-medium">{{ $patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $patient->dob->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 capitalize">{{ $patient->gender }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600">{{ $patient->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                <a href="{{ route('secretary.patients.show', $patient) }}" class="text-blue-600 hover:underline dark:text-blue-400">{{ __('View') }}</a>
                                <a href="{{ route('secretary.patients.edit', $patient) }}" class="text-yellow-600 hover:underline dark:text-yellow-400">{{ __('Edit') }}</a>
                                <form action="{{ route('secretary.patients.destroy', $patient) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Remove this patient?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline dark:text-red-400">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-400">{{ __('No patients registered yet.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $patients->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>