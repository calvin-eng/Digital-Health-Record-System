<x-sidebar-layout>
    <x-slot:sidebarLinks>@include('partials.sidebar-admin')</x-slot:sidebarLinks>
    @section('page-title', 'Ripoti')
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reports</h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Patients</h3>
                    <p class="text-sm text-gray-600 mb-4">Export all patient records including reg number, name, DOB, and registration date.</p>
                    <a href="{{ route('admin.reports.patients.pdf') }}"
                       class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.patients.export') }}"
                       class="inline-block ml-2 bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                        XLSX
                    </a>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Vaccinations</h3>
                    <p class="text-sm text-gray-600 mb-4">Export all vaccination records including child, vaccine, date given, and status.</p>
                    <a href="{{ route('admin.reports.vaccinations.pdf') }}"
                       class="inline-block bg-green-600 text-white px-4 py-2 rounded-md text-sm hover:bg-green-700 dark:bg-green-500 dark:hover:bg-green-600">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.vaccinations.export') }}"
                       class="inline-block ml-2 bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                        XLSX
                    </a>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Appointments</h3>
                    <p class="text-sm text-gray-600 mb-4">Export all appointments including patient, date, status, and assigned RCH staff.</p>
                    <a href="{{ route('admin.reports.appointments.pdf') }}"
                       class="inline-block bg-amber-600 text-white px-4 py-2 rounded-md text-sm hover:bg-amber-700 dark:bg-amber-500 dark:hover:bg-amber-600">
                        Export PDF
                    </a>
                    <a href="{{ route('admin.reports.appointments.export') }}"
                       class="inline-block ml-2 bg-gray-200 text-gray-700 px-3 py-2 rounded-md text-xs hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                        XLSX
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-sidebar-layout>
