<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', __('Reports'))
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-surface border border-border rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-text-primary mb-2">Patients</h3>
                    <p class="text-sm text-text-secondary mb-4">Export all patient records including reg number, name, DOB, and registration date.</p>
                    <a href="{{ route('admin.reports.patients.pdf') }}"
                       class="inline-block bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.patients.export') }}"
                       class="inline-block ml-2 bg-surface border border-border text-text-secondary px-3 py-2 rounded-md text-xs hover:bg-surface">
                        XLSX
                    </a>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-text-primary mb-2">Vaccinations</h3>
                    <p class="text-sm text-text-secondary mb-4">Export all vaccination records including child, vaccine, date given, and status.</p>
                    <a href="{{ route('admin.reports.vaccinations.pdf') }}"
                       class="inline-block bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.vaccinations.export') }}"
                       class="inline-block ml-2 bg-surface border border-border text-text-secondary px-3 py-2 rounded-md text-xs hover:bg-surface">
                        XLSX
                    </a>
                </div>
                <div class="bg-surface border border-border rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-text-primary mb-2">Appointments</h3>
                    <p class="text-sm text-text-secondary mb-4">Export all appointments including patient, date, status, and assigned RCH staff.</p>
                    <a href="{{ route('admin.reports.appointments.pdf') }}"
                       class="inline-block bg-primary text-white px-4 py-2 rounded-md text-sm hover:bg-primary-dark">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.appointments.export') }}"
                       class="inline-block ml-2 bg-surface border border-border text-text-secondary px-3 py-2 rounded-md text-xs hover:bg-surface">
                        XLSX
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
