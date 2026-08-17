<x-sidebar-layout>
<x-slot:sidebarLinks>@include('partials.sidebar-rch')</x-slot:sidebarLinks>
@section('page-title', __('Patients'))
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('partials.filters.patient-filters')

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Reg No.') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Age') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Phone') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($patients as $patient)
                        <tr>
                            <td class="px-6 py-4 text-sm font-mono text-text-secondary">{{ $patient->reg_number }}</td>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $patient->age() }} yrs</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $patient->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('rch.patients.show', $patient) }}" class="text-text-secondary hover:underline">{{ __('View') }}</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-text-secondary">{{ __('No patients found.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $patients->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>