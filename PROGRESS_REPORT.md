# DHRS Repository Progress Report

## Web-Admin

| Feature | Status (Done/Partial/Missing) | File(s) | Notes |
|---|---|---|---|
| Admin routes (prefixed `admin`) | Done | `routes/web.php` | `GET admin/dashboard`; `users` resource (`index/create/store/edit/update/destroy`); `PATCH admin/users/{user}/toggle-active`. |
| Admin controllers + CRUD coverage | Partial | `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/DashboardController.php` | `UserController`: `index/create/store/edit/update/destroy` implemented; `show` intentionally excluded in route. No explicit stub/TODO methods found. |
| Admin views mapped to routes | Partial | `resources/views/dashboards/admin.blade.php`, `resources/views/admin/users/index.blade.php`, `resources/views/admin/users/edit.blade.php`, `resources/views/admin/create.blade.php` | `admin.users.create` route returns `view('admin.users.create')`, but `resources/views/admin/users/create.blade.php` is missing. A likely misnamed file exists at `resources/views/admin/create.blade.php`. |
| Models/tables/migrations (global Laravel data layer) | Done | `app/Models/*.php`, `database/migrations/*.php` | Models present: `User, Patient, Child, MaternalRecord, Vaccination, Appointment, ChildGrowthRecord, ChildVitaminRecord, ChildDewormingRecord, SmsLog`. Matching table migrations exist; no referenced model/table found missing a migration. |
| Activity log / export / scheduling checks | Partial | `composer.json`, `app/Http/Controllers/Parent/ChildPdfController.php`, `app/Http/Controllers/Api/ChildController.php`, `routes/console.php`, `app/Console/Commands/SendHealthReminders.php` | `barryvdh/laravel-dompdf` is installed and used. `spatie/laravel-activitylog` and `laravel-excel` are not installed/used. Reminder scheduling exists: `Schedule::command('reminders:send')->daily()` with notification + SMS logic. |

## Web-RCH

| Feature | Status (Done/Partial/Missing) | File(s) | Notes |
|---|---|---|---|
| RCH routes (prefixed `rch`) | Partial | `routes/web.php` | Includes dashboard, patient list/detail, nested records/children, vaccinations, growth/vitamin/deworming, appointments. Resource declarations also generate `show` routes for maternal records and vaccinations. |
| RCH controllers + CRUD coverage | Partial | `app/Http/Controllers/Rch/*.php` | `PatientController(index,show)` done; `ChildController(create,store,show,edit,update,destroy)` done; `MaternalRecordController(create,store,edit,update,destroy)` **missing `show`**; `VaccinationController(create,store,edit,update,destroy)` **missing `show`**; `AppointmentController(index,update)` done; Growth/Vitamin/Deworming store+destroy done. |
| RCH views mapped to routes | Partial | `resources/views/rch/**/*.blade.php` | Existing: patients (index/show), children (create/edit/show), records (create/edit), vaccinations (create/edit), appointments (index). Generated routes `rch.patients.records.show` and `rch.children.vaccinations.show` have no corresponding controller method/view. |
| RCH data model usage | Done | `app/Models/*.php`, `database/migrations/*.php` | RCH-used entities (`patients`, `children`, `maternal_records`, `vaccinations`, `appointments`, growth/vitamin/deworming tables) are all backed by migrations. |

## Web-Secretary

| Feature | Status (Done/Partial/Missing) | File(s) | Notes |
|---|---|---|---|
| Secretary routes (prefixed `secretary`) | Partial | `routes/web.php` | Includes dashboard + full resources for `patients` and `appointments`. |
| Secretary controllers + CRUD coverage | Partial | `app/Http/Controllers/Secretary/PatientController.php`, `app/Http/Controllers/Secretary/AppointmentController.php` | `PatientController` has full CRUD (`index/create/store/show/edit/update/destroy`). `AppointmentController` has `index/create/store/edit/update/destroy` but **missing `show`** while resource route generates it. |
| Secretary views mapped to routes | Partial | `resources/views/secretary/patients/*.blade.php`, `resources/views/secretary/appointments/*.blade.php`, `resources/views/dashboards/secretary.blade.php` | Patient views complete. Appointment `index/create/edit` exist; `secretary.appointments.show` view/handler missing. |
| Secretary data model usage | Done | `app/Models/Patient.php`, `app/Models/Appointment.php`, `database/migrations/*patients*`, `*appointments*` | Required tables and relationships exist in migrations/models. |

## Web-Parent

| Feature | Status (Done/Partial/Missing) | File(s) | Notes |
|---|---|---|---|
| Parent web routes (prefixed `parent`) | Done | `routes/web.php` | `parent/dashboard`, `parent/records`, `parent/appointments`, `parent/children/{child}/card`, and 3 PDF download routes are defined. |
| Parent API routes (role:parent middleware) | Partial | `routes/api.php` | Implemented: `/patient`, `/maternal-records`, `/children`, `/children/{child}/vaccinations`, `/children/{child}/health-summary`, `/children/{child}/pdf/{summary|vaccinations|growth}`, `/appointments`, `/notifications`, `/notifications/read`, plus `/login`, `/logout`, `/me`, `/profile/picture`. |
| Parent controllers + CRUD/custom action coverage | Done | `app/Http/Controllers/Parent/PortalController.php`, `app/Http/Controllers/Parent/ChildPdfController.php`, `app/Http/Controllers/Api/ParentPortalController.php`, `app/Http/Controllers/Api/ChildController.php`, `app/Http/Controllers/Api/AuthController.php` | Parent portal and PDF actions are implemented; API endpoints are implemented for parent read/download flows. `AuthController@login` restricts mobile API access to `role=parent`. |
| Parent views mapped to routes | Done | `resources/views/parent/*.blade.php`, `resources/views/dashboards/parent.blade.php`, `resources/views/pdf/*.blade.php` | Parent dashboard/records/appointments/child-card and all 3 PDF Blade templates are present. |
| Notifications/reminders | Done | `app/Notifications/*.php`, `routes/console.php`, `app/Console/Commands/SendHealthReminders.php` | Database notifications + scheduled reminder command are wired and active. |

## Android

| Feature | Status (Done/Partial/Missing) | File(s) | Notes |
|---|---|---|---|
| Composable screens inventory | Done | `android/app/src/main/java/com/dhrs/app/ui/screens/*.kt`, `android/app/src/main/java/com/dhrs/app/ui/navigation/NavGraph.kt` | Screens found: `LoginScreen`, `HomeScreen`, `RchHomeScreen`, `HealthRecordsScreen`, `MyChildrenScreen`, `ChildHealthCardScreen`, `AppointmentsScreen`, `NotificationsScreen`, `AccountScreen` (+ `ChildDataEntrySheet` as a data-entry composable). |
| Screen → API endpoint mapping | Partial | `android/app/src/main/java/com/dhrs/app/data/remote/api/*.kt`, `android/app/src/main/java/com/dhrs/app/repository/*.kt`, `android/app/src/main/java/com/dhrs/app/ui/viewmodel/*.kt` | **Login**: `POST /login` (+ logout `POST /logout`). **Home**: `GET /patient`. **RchHome**: `GET /children`, `GET /appointments`. **HealthRecords**: `GET /maternal-records`. **MyChildren**: `GET /children`. **ChildHealthCard**: `GET /children/{id}/health-summary`, `GET /children/{id}/pdf/{type}`, and attempts `POST /children/{id}/vaccinations|growth-records|vitamin-records|deworming-records`. **Notifications**: `GET /notifications`, `POST /notifications/read`. **Account**: `POST /profile/picture`. |
| Android/backend endpoint alignment | Partial | `routes/api.php`, `android/.../ChildHealthSummaryApi.kt` | Parent read/download endpoints are present server-side. However, Android POST child-record endpoints are **not defined in `routes/api.php`** (they exist only in web `rch/*` routes), so RCH data-entry calls are currently unmatched on API. |
| Language toggle + translation completeness (`values` vs `values-sw`) | Partial | `android/app/src/main/res/values/strings.xml`, `android/app/src/main/res/values-sw/strings.xml`, `android/app/src/main/java/com/dhrs/app/ui/screens/*.kt` | `values` and `values-sw` key sets match (no missing keys). But UI text is mostly hardcoded in composables/viewmodels and there are no `stringResource(...)` usages in app UI code, so runtime language toggle is incomplete/inconsistent. |
| Admin-role screens (should be none/minimal) | Partial | `android/app/src/main/java/com/dhrs/app/ui/navigation/NavGraph.kt`, `android/app/src/main/java/com/dhrs/app/ui/screens/*.kt` | No dedicated admin composable screen exists (minimal admin surface), but nav logic routes `admin` to generic `HOME`. Also API login currently allows parent role only, limiting practical non-parent screen access from app login. |

