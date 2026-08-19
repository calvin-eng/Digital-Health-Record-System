<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', __('Patients'))
    <x-slot name="header">
        <a href="{{ route('secretary.patients.create') }}"
           class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
            + {{ __('Register Patient') }}
        </a>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 bg-success-bg border border-success px-4 py-3 rounded text-success">
                    {{ session('success') }}
                </div>
            @endif

            @include('partials.filters.patient-filters')

            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Reg No.') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('DOB') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Gender') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Category') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Phone') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('System Access') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($patients as $patient)
                        <tr>
                            <td class="px-6 py-4 text-sm font-mono text-text-secondary">{{ $patient->reg_number }}</td>
                            <td class="px-6 py-4 text-sm text-text-primary font-medium">{{ $patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $patient->dob->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ __('patients.' . $patient->gender) }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-0.5 rounded text-xs
                                    {{ $patient->patient_category === 'postnatal' ? 'bg-success-bg text-success' : 'bg-info-bg text-info' }}">
                                    {{ __('patients.' . $patient->patient_category) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $patient->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                @if($patient->has_system_access)
                                    <span class="px-2 py-0.5 rounded text-xs bg-success-bg text-success">{{ __('Has Access') }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs bg-surface text-text-secondary">{{ __('No Access') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                <a href="{{ route('secretary.patients.show', $patient) }}" class="text-text-secondary hover:underline">{{ __('View') }}</a>
                                <a href="{{ route('secretary.patients.edit', $patient) }}" class="text-text-secondary hover:underline">{{ __('Edit') }}</a>
                                <form action="{{ route('secretary.patients.destroy', $patient) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Remove this patient?')">
                                    @csrf @method('DELETE')
                                    <button class="text-danger hover:underline">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-text-secondary">{{ __('No patients registered yet.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $patients->links() }}</div>
            </div>
        </div>
    </div>
</x-sidebar-layout>