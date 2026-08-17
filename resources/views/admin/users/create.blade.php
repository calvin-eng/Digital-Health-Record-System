<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', __('Create User'))
    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                @if($errors->any())
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm">
                        <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $preselectedPatient?->name ?? '') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm {{ $preselectedPatient ? 'bg-gray-100 cursor-not-allowed' : '' }}"
                               {{ $preselectedPatient ? 'readonly' : '' }}>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Email *</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $preselectedPatient?->phone ?? '') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    @if($preselectedPatient)
                        <input type="hidden" name="role" value="parent">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Role *</label>
                            <select disabled class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm sm:text-sm cursor-not-allowed">
                                <option selected>Parent</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Link Patient *</label>
                            <input type="hidden" name="patient_id" value="{{ $preselectedPatient->id }}">
                            <div class="mt-1 block w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-sm text-gray-700">
                                <span class="font-mono">{{ $preselectedPatient->reg_number }}</span> — {{ $preselectedPatient->name }}
                            </div>
                            <p class="mt-1 text-xs text-gray-500">This patient is locked and will be linked to this account.</p>
                        </div>
                    @else
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Role *</label>
                        <select name="role" id="role-select" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="admin">Admin</option>
                            <option value="rch">RCH (Doctor/Nurse)</option>
                            <option value="secretary">Secretary</option>
                            <option value="parent" {{ old('role') === 'parent' ? 'selected' : '' }}>Parent</option>
                        </select>
                    </div>

                    <div id="patient-field" class="{{ old('role') === 'parent' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-gray-700">Link Patient *</label>
                        <select name="patient_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="">— Select Patient —</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->reg_number }} — {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Only patients not already linked to a parent account are shown.</p>
                    </div>
                    @endif
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Password *</label>
                        <input type="password" name="password" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Confirm Password *</label>
                        <input type="password" name="password_confirmation" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const roleSelect = document.getElementById('role-select');
        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                document.getElementById('patient-field').classList.toggle('hidden', this.value !== 'parent');
            });
        }
    </script>
</x-sidebar-layout>