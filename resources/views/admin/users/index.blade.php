<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', __('Users'))
    <x-slot name="header">
        <a href="{{ route('admin.users.create') }}"
           class="bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">+ {{ __('New User') }}</a>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div class="mb-4 bg-success-bg border border-success px-4 py-3 rounded text-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-danger-bg border border-danger px-4 py-3 rounded text-danger">{{ session('error') }}</div>
            @endif

            <div class="mb-4 border-b border-gray-200">
                <nav class="flex -mb-px space-x-6 text-sm font-medium">
                    <a href="{{ route('admin.users.index') }}"
                       class="border-b-2 pb-3 {{ request('tab') !== 'no-access' ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:text-text-primary' }}">
                        {{ __('Has System Access') }}
                    </a>
                    <a href="{{ route('admin.users.index', ['tab' => 'no-access']) }}"
                       class="border-b-2 pb-3 {{ request('tab') === 'no-access' ? 'border-primary text-primary' : 'border-transparent text-text-secondary hover:text-text-primary' }}">
                        {{ __('No System Access') }}
                    </a>
                </nav>
            </div>

            @if(request('tab') === 'no-access')
            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Reg No.') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Phone') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @forelse($patientsWithoutAccess as $patient)
                        <tr>
                            <td class="px-6 py-4 text-sm font-mono text-text-secondary">{{ $patient->reg_number }}</td>
                            <td class="px-6 py-4 text-sm text-text-primary font-medium">{{ $patient->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $patient->phone ?? '—' }}</td>
                            <td class="px-6 py-4 text-sm">
                                <a href="{{ route('admin.users.create', ['patient_id' => $patient->id]) }}"
                                   class="bg-primary text-white px-3 py-1 rounded text-xs hover:bg-primary-dark">{{ __('Grant Access') }}</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-text-secondary">{{ __('All patients have system access.') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @else
            <div class="bg-surface border border-border rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-border">
                    <thead class="bg-surface">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Name') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Email') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Role') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Status') }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-text-secondary uppercase">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-surface divide-y divide-border">
                        @foreach($users as $user)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-text-primary">{{ $user->name }}</td>
                            <td class="px-6 py-4 text-sm text-text-secondary">{{ $user->email }}</td>
                            <td class="px-6 py-4 text-sm capitalize text-text-secondary">{{ $user->role }}</td>
                            <td class="px-6 py-4 text-sm">
                                <span class="px-2 py-0.5 rounded text-xs {{ $user->is_active ? 'bg-success-bg text-success' : 'bg-danger-bg text-danger' }}">
                                    {{ $user->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm space-x-2">
                                <form action="{{ route('admin.users.impersonate', $user) }}" method="POST" class="inline">
                                    @csrf
                                    <button class="text-primary hover:underline">{{ __('Impersonate') }}</button>
                                </form>
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-text-secondary hover:underline">{{ __('Edit') }}</a>
                                <form action="{{ route('admin.users.toggle', $user) }}" method="POST" class="inline">
                                    @csrf @method('PATCH')
                                    <button class="text-primary hover:underline">{{ $user->is_active ? __('Deactivate') : __('Activate') }}</button>
                                </form>
                                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('Delete this account?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="text-danger hover:underline">{{ __('Delete') }}</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $users->links() }}</div>
            </div>
            @endif
        </div>
    </div>
</x-sidebar-layout>