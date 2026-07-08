<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', 'Edit Appointment')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Appointment</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('secretary.appointments.update', $appointment) }}" method="POST" class="space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Patient *</label>
                        <select name="patient_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id', $appointment->patient_id) == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->reg_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Assign RCH Staff</label>
                        <select name="rch_user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="">-- Unassigned --</option>
                            @foreach($rchStaff as $staff)
                                <option value="{{ $staff->id }}" {{ old('rch_user_id', $appointment->rch_user_id) == $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date & Time *</label>
                        <input type="datetime-local" name="scheduled_at"
                            value="{{ old('scheduled_at', $appointment->scheduled_at->format('Y-m-d\TH:i')) }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Type *</label>
                        <select name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="antenatal"   {{ old('type', $appointment->type) === 'antenatal'   ? 'selected' : '' }}>Antenatal</option>
                            <option value="postnatal"   {{ old('type', $appointment->type) === 'postnatal'   ? 'selected' : '' }}>Postnatal</option>
                            <option value="vaccination" {{ old('type', $appointment->type) === 'vaccination' ? 'selected' : '' }}>Vaccination</option>
                            <option value="general"     {{ old('type', $appointment->type) === 'general'     ? 'selected' : '' }}>General</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status *</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="pending"   {{ old('status', $appointment->status) === 'pending'   ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ old('status', $appointment->status) === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="completed" {{ old('status', $appointment->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $appointment->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes', $appointment->notes) }}</textarea>
                    </div>
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('secretary.appointments.index') }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">Update Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>