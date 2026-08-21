<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-secretary')</x-slot:sidebarLinks>
    @section('page-title', 'Edit Appointment')
    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-surface border border-border rounded-lg p-6">
                <form action="{{ route('secretary.appointments.update', $appointment) }}" method="POST" class="space-y-4"
                      x-data="{
                          filterTypes() {
                              const patient = this.$refs.patient;
                              const type = this.$refs.type;
                              if (!patient || !type) return;
                              const selected = patient.options[patient.selectedIndex];
                              const category = selected ? selected.dataset.category : null;
                              const hasChildren = selected ? selected.dataset.hasChildren === '1' : false;
                              for (const opt of type.options) {
                                  const cats = (opt.dataset.categories || '').split(',').filter(Boolean);
                                  if (cats.length === 0) { opt.hidden = category !== null; continue; }
                                  opt.hidden = !(cats.includes(category) && (!(opt.dataset.needsChildren === '1') || hasChildren));
                              }
                          }
                      }"
                      x-init="filterTypes()">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Patient *</label>
                        <select name="patient_id" x-ref="patient" x-on:change="filterTypes()" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}"
                                    data-category="{{ $p->patient_category }}"
                                    data-has-children="{{ $p->children_count > 0 ? '1' : '0' }}"
                                    {{ old('patient_id', $appointment->patient_id) == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->reg_number }})</option>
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
                        @if($appointment->type === 'consultation')
                            <input type="hidden" name="type" value="consultation">
                            <p class="mt-1 text-sm text-text-secondary">Consultation (from clinic request)</p>
                        @else
                            <select name="type" x-ref="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                                <option value="" disabled>-- Select Type --</option>
                                <option value="antenatal"   data-categories="antenatal" {{ old('type', $appointment->type) === 'antenatal'   ? 'selected' : '' }}>{{ __('antenatal') }}</option>
                                <option value="postnatal"   data-categories="postnatal" {{ old('type', $appointment->type) === 'postnatal'   ? 'selected' : '' }}>{{ __('postnatal') }}</option>
                                <option value="vaccination" data-categories="postnatal" data-needs-children="1" {{ old('type', $appointment->type) === 'vaccination' ? 'selected' : '' }}>{{ __('vaccination') }}</option>
                            </select>
                        @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status *</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">
                            <option value="pending"   {{ old('status', $appointment->status) === 'pending'   ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ old('status', $appointment->status) === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="cancelled" {{ old('status', $appointment->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Notes (English)') }}</label>
                        <textarea name="notes_en" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes_en', $appointment->notes_en) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Notes (Swahili)') }}</label>
                        <textarea name="notes_sw" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm sm:text-sm">{{ old('notes_sw', $appointment->notes_sw) }}</textarea>
                    </div>
                    @if($appointment->notes && ! $appointment->notes_en && ! $appointment->notes_sw)
                        <p class="text-xs text-text-secondary">{{ __('Legacy Note') }}: {{ $appointment->notes }}</p>
                    @endif
                    <div class="flex justify-end gap-3">
                        <a href="{{ route('secretary.appointments.index') }}" class="px-4 py-2 text-sm text-gray-800 bg-gray-200 hover:bg-gray-300 rounded-md dark:bg-gray-700 dark:hover:bg-gray-600 dark:text-gray-100">Cancel</a>
                        <button type="submit" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-md dark:bg-blue-500 dark:hover:bg-blue-600">Update Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-sidebar-layout>
