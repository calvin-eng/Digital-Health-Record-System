# DHRS — Digital Health Records System
## Technical Project Report

> Project root: `C:\Users\craig\DHRS` · Generated: August 2026
>
> DHRS is a **Maternal & Child Health (RCH — Reproductive & Child Health) record system** with a role-based Laravel web portal and a Jetpack Compose Android app for parents and health workers.

---

## 1. Project Overview

| Area | Technology |
|---|---|
| Backend framework | Laravel 13 (PHP ^8.3) |
| Frontend (web) | Blade + Tailwind CSS 3 + Alpine.js, bundled via Vite 8 |
| Database | MySQL by default (`.env`: `DB_CONNECTION=mysql`, db `dhrs`) — a SQLite fallback (`database/database.sqlite`) is wired in config |
| Auth (web) | Laravel Breeze (session + password reset + email verification) |
| Auth (API) | Laravel Sanctum personal access tokens |
| Key packages | `barryvdh/laravel-dompdf` (PDF), `openspout/openspout` (XLSX), `spatie/laravel-activitylog` (audit log) |
| Testing | Pest (feature + unit) |
| Mobile | Native Android, Kotlin 1.9.22, Jetpack Compose (Material 3), Retrofit + OkHttp + Moshi, DataStore, Coil, Navigation-Compose. package `com.dhrs.app` |
| Roles | `admin` · `rch` (nurse/doctor) · `secretary` (front desk) · `parent` |

Environment note: `.env` points at `mysql://root@127.0.0.1/dhrs`, while config default is SQLite; an actual schema `dhrs` is expected on MySQL.

---

## 2. Architecture Overview

```
                    ┌──────────────────────────────┐
   Web Browser ───▶ │  Laravel 13 (Blade portal)    │
   (4 role portals)│  routes/web.php  (role:*)       │
                    └───────┬──────────────────────┘
                            │ Eloquent
                    ┌───────▼──────────────────────┐
   Android App ───▶ │  REST JSON API  /api/*        │
                    │  routes/api.php (Sanctum)    │
                    └───────┬──────────────────────┘
                            │ Eloquent
                    ┌───────▼──────────────────────┐
                    │  MySQL database (ds: dhrs)    │
                    └──────────────────────────────┘
```

* **Domain model**: `Patient` (mother) → `Child` (children) → health records (`MaternalRecord`, `Vaccination`, `ChildGrowthRecord`, `ChildVitaminRecord`, `ChildDewormingRecord`). `Appointment` + `AppointmentChangeRequest` manage clinic visits. `Badge` + `child_badges` provide gamified health milestones.
* **Backend services**: `ChildHealthSummaryService`, `BadgeEvaluationService`, `SmsService` (simulated), plus observers and a scheduled reminder command.
* **Observers** (`AppServiceProvider` boot): `VaccinationObserver` re-scores badges when a vaccination is saved; `AppointmentObserver` re-scores badges when an appointment is marked `completed`.

---

## 3. Functionalities (Modules & Status)

### 3.1 Authentication, Roles & Account Management — ✅ Complete

| Feature | Details | Status |
|---|---|---|
| Web auth (login/register/password reset/verify/confirm) | Breeze controllers + `routes/auth.php` | ✅ Done |
| Role authorization | `RoleMiddleware` (`routes/web.php` uses role gates per prefix group; checks `is_active`) | ✅ Done |
| User deactivation | Admin `toggle-active`; disabled accounts logged out / blocked with 403 (`RoleMiddleware`, `Api\AuthController`) | ✅ Done |
| API token auth | Sanctum; `POST /api/login|logout`, `GET /api/me` | ✅ Done |
| Profile management (web) | Edit / update / destroy / avatar upload / show page | ✅ Done |
| Impersonation | Admin can impersonate non-admin users; leave via `admin.impersonate.leave` | ✅ Done |
| Locale switch (web) | `POST /language/{en\|sw}` session-based | ✅ Done |

### 3.2 Admin Module — ✅ Complete

| Feature | Endpoints (prefix `/admin`) | Status |
|---|---|---|
| Dashboard stats | `GET admin/dashboard` (total patients, active staff, today's appointments, 7-day registrations) | ✅ Done |
| User management CRUD | `users` resource (index/create/store/edit/update/destroy) — creation links parent accounts to patients | ✅ Done |
| `toggle-active`, `impersonate` | `PATCH|POST /admin/users/...` | ✅ Done |
| Reports (PDF) | `GET admin/reports/{patients\|vaccinations\|appointments}/pdf` (DomPDF) | ✅ Done |
| Reports (XLSX) | `GET admin/reports/{patients\|vaccinations\|appointments}/xlsx` (OpenSpout) | ✅ Done |
| Activity log viewer | `GET admin/activity-logs` (spatie) | ✅ Done |
| Views | `resources/views/admin/**` complete | ✅ Done |

### 3.3 RCH (Health Worker) Module — ✅ Complete (minor gaps)

| Feature | Endpoints (prefix `/rch`) | Status |
|---|---|---|
| Dashboard | `GET rch/dashboard` | ✅ Done |
| Patient list / detail | `rch.patients.{index,show}` | ✅ Done |
| Maternal records CRUD | `rch.patients.records.*` (`create/store/show/edit/update/destroy`) | ✅ Done |
| Children CRUD | `rch.patients.children.*` + `rch.children.show` | ✅ Done |
| Vaccinations CRUD | `rch.children.vaccinations.*` (`create/store/show/edit/update/destroy`) | ✅ Done |
| Growth / Vitamin / Deworming records | `store` + `destroy` on nested resource routes | ✅ Done |
| Appointments | `rch.appointments.{index,update}` (status update, filters) | ✅ Done |
| Views | `resources/views/rch/**` all present incl. `records/show.blade.php`, `vaccinations/show.blade.php` | ✅ Done |
| Domain gap | No `rch.patients.*` show-only detail for *vaccination-schedule* CSV/import; growth record has no `edit/show` endpoint (only store/destroy) | ⚠️ Minor |

### 3.4 Secretary Module — Partial → Mostly Complete

| Feature | Endpoints (prefix `/secretary`) | Status |
|---|---|---|
| Dashboard | `GET secretary/dashboard` | ✅ Done |
| Patients full CRUD | `secretary.patients.*` all methods | ✅ Done |
| Appointments full CRUD | `secretary.appointments.*` all methods (incl. `show`) | ✅ Done |
| Appointment change-request approval | `secretary.appointment-requests.{index,approve,reject}` (+ notifications on outcome) | ✅ Done |
| Views | All present including `appointments/show.blade.php` | ✅ Done |
| Gap | Appointment change-request flow has no filtering/pagination on index | ⚠️ Minor |

### 3.5 Parent Module (Web) — ✅ Complete

| Feature | Endpoints (prefix `/parent`) | Status |
|---|---|---|
| Dashboard, records, appointments | `parent.dashboard`, `parent.records`, `parent.appointments` | ✅ Done |
| Child health card | `parent.children/{child}/card` | ✅ Done |
| PDF downloads | `parent.children/{child}/pdf/{summary\|vaccinations\|growth}` | ✅ Done |
| Web notifications | Nav-bar dropdown + mark-all-read | ✅ Done |

### 3.6 Shared / Cross-cutting Backend Services — ✅ Complete

| Service / Feature | Description | Status |
|---|---|---|
| `ChildHealthSummaryService` | Weighted completion score: vaccinations 35% · vitamin A 15% · deworming 15% · growth 35% (from `config/vaccine-schedule.php` + milestone arrays `[6,12,...,54]`); traffic-light card (`green/amber/red`) | ✅ Done |
| `BadgeEvaluationService` + `BadgeSeeder` | 7 badges (`first-vaccine`, `halfway-vaccinated`, `fully-vaccinated`, `attendance-3/6`, `one-year-checked`, `rch-schedule-complete`); criteria types: `vaccination_complete`, `attendance_streak`, `growth_milestone`, `schedule_complete`; idempotent + parent notification | ✅ Done |
| Reminders (`SendHealthReminders`, scheduled daily) | Notifies parent + RCH staff + SMS for appointments within 24h (pending/confirmed) and vaccinations due within 3 days | ✅ Done |
| `SmsService` | **Simulated** — writes `sms_logs` + logs instead of a real gateway (Africa's Talking noted in comments). Swap to real HTTP when ready | ⚠️ Simulated |
| Database notifications | `BadgeEarned`, `AppointmentReminder`, `VaccinationDue`, `AppointmentChangeApproved`, `AppointmentChangeOutcome` (all DB channel) | ✅ Done |
| PDF generation | Child summary/vaccinations/growth + admin reports via DomPDF | ✅ Done |
| XLSX export | Patients / Vaccinations / Appointments via OpenSpout `Writer` | ✅ Done |
| Audit log | spatie `LogsActivity` on `User`, `Patient`, `Appointment`, `AppointmentChangeRequest`, `Vaccination` | ✅ Done |

### 3.7 REST API (used by the mobile app) — ✅ Complete

`routes/api.php` (Sanctum-guarded):

| Method | Path | Role | Purpose |
|---|---|---|---|
| POST | `/api/login` | — | Parent-only login (non-parent rejected) |
| POST | `/api/logout` | all | Revoke current token |
| GET | `/api/me` | all | Current user |
| POST | `/api/profile/picture` | all | Upload avatar |
| POST | `/api/children/{child}/vaccinations` | rch | Record vaccination |
| POST | `/api/children/{child}/growth-records` | rch | Record growth visit |
| POST | `/api/children/{child}/vitamin-records` | rch | Record Vitamin A |
| POST | `/api/children/{child}/deworming-records` | rch | Record deworming |
| GET | `/api/patient` | parent | Linked patient profile |
| GET | `/api/maternal-records` | parent | Maternal history |
| GET | `/api/children` | parent | Children list (+vaccinations) |
| GET | `/api/children/{child}/vaccinations` | parent | Vaccination list |
| GET | `/api/children/{child}/health-summary` | parent | Status + summary + badges (awards badges, marks seen) |
| GET | `/api/children/{child}/pdf/{summary\|vaccinations\|growth}` | parent | PDF download |
| GET | `/api/appointments` | parent | Appointments + latest change request |
| POST | `/api/appointments/{id}/request-change` | parent | Submit cancel/reschedule request |
| GET | `/api/notifications` · POST `/api/notifications/read` | parent | Inbox |

### 3.8 Tests — ✅ Adequate

Pest tests exist for: authentication, registration, password reset/update, email verification, profile, appointment change requests, badge evaluation, health summary, filtering, patient-access grant, name formatting. (15 feature files + unit.)

---

## 4. Database Schema

19 tables. All created via migrations in `database/migrations/`.

### 4.1 Core tables

**`users`**
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK, auto |
| name | string | |
| email | string | UNIQUE |
| email_verified_at | timestamp | nullable |
| password | string | (hashed cast) |
| remember_token | string | nullable |
| role | string | added `2026_06_18_213551` (admin/rch/secretary/parent) |
| is_active | boolean | `2026_06_19_021042`, default true |
| avatar | string | `2026_07_08_000005`, nullable (storage path) |
| phone | string | via migration (nullable) |
| created_at / updated_at | timestamps | |

Support tables (framework): `password_reset_tokens` (email PK), `sessions`, `cache`, `jobs`, `personal_access_tokens` (Sanctum).

**`patients`** — a mother/client (soft-deleted)
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| user_id | FK→users | nullable, `nullOnDelete`, **UNIQUE** (`2026_07_17_114135`) — links a linked parent login |
| reg_number | string | **UNIQUE** (e.g. `RCH-2025-0001`) |
| name | string | |
| dob | date | |
| gender | enum | `female` \| `male` |
| phone | string(20) | nullable |
| address | text | nullable |
| next_of_kin / next_of_kin_phone | string / string(20) | nullable |
| medical_notes | text | nullable |
| deleted_at | timestamp | soft delete |

**`children`** — a child of a patient (soft-deleted)
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| patient_id | FK→patients | cascadeOnDelete (mother) |
| name, dob, gender (male/female) | — | |
| birth_weight_kg | float | nullable |
| notes | text | nullable |
| deleted_at | timestamp | |

**`maternal_records`** — ANC/PNC visit
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| patient_id | FK→patients | cascadeOnDelete |
| rch_user_id | FK→users | recorded-by |
| visit_date | date | |
| gestation_weeks | int | nullable |
| weight_kg | float | nullable |
| blood_pressure | string | e.g. `120/80` |
| hemoglobin | string | nullable |
| diagnosis / treatment / notes | text | nullable |
| visit_type | enum | `antenatal` \| `postnatal` \| `general`, default `antenatal` |

**`vaccinations`**
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| child_id | FK→children | cascadeOnDelete |
| rch_user_id | FK→users | |
| vaccine_name | string | e.g. BCG, OPV, MR |
| dose_number | tinyint | `2026_07_08_000004`, nullable |
| scheduled_age_weeks | tinyint | nullable |
| scheduled_age_months | tinyint | nullable |
| date_given | date | |
| next_due | date | nullable |
| batch_number | string | nullable |
| notes | text | nullable |

**`appointments`**
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| patient_id | FK→patients | cascadeOnDelete |
| rch_user_id | FK→users | nullable, `nullOnDelete` (skip `null` for triage) |
| created_by | FK→users | secretary/admin who booked |
| scheduled_at | datetime | |
| rescheduled_from | datetime | `2026_08_06_000002`, nullable |
| status | enum | `pending` \| `confirmed` \| `completed` \| `cancelled` (default pending) |
| type | enum | `antenatal` \| `postnatal` \| `vaccination` \| `general` (default general) |
| notes | text | nullable |

**`appointment_change_requests`**
| Column | Type | Constraints |
|---|---|---|
| id | bigint | PK |
| appointment_id | FK→appointments | cascadeOnDelete |
| requested_by | FK→users | |
| reason | enum | `cancel` \| `reschedule_conflict` \| `reschedule_distance` \| `other` |
| custom_reason | string | nullable |
| requested_date | date | nullable |
| status | enum | `pending` \| `approved` \| `rejected` |
| reviewed_by | FK→users | nullable, `nullOnDelete` |

### 4.2 Child sub-records (soft-deleted)

**`child_growth_records`**
`child_id` (FK cascade) · `visit_date` · `weight_kg` decimal(5,2) · `height_cm` decimal(5,2) null · `growth_status` enum(`nzuri`/`hafifu`/`mbaya`) · `return_date` null · `notes` null · `recorded_by` (FK→users)

**`child_vitamin_records`**
`child_id` (FK cascade) · `given_date` · `month_milestone` tinyint · `dose_number` tinyint default 1 · `recorded_by` (FK→users)

**`child_deworming_records`**
`child_id` (FK cascade) · `given_date` · `month_milestone` tinyint · `drug_used` null · `recorded_by` (FK→users)

### 4.3 Support / application tables

| Table | Key columns | Purpose |
|---|---|---|
| `notifications` | uuid `id` PK · `type` · `notifiable` (morphs) · `data` text · `read_at` | Laravel notification inbox |
| `sms_logs` | `to_phone` · `message` · `status` enum(`sent`/`failed`) | Simulated SMS audit |
| `activity_log` | spatie schema | Audit trail |
| `badges` | `slug` **UNIQUE** · `name` · `description` · `icon` · `criteria_type` · `criteria_config` **json** · `is_active` | Badge definitions |
| `child_badges` | `child_id` FK · `badge_id` FK · `awarded_at` · `seen_at` · **UNIQUE(child_id, badge_id)** | Earned badges (pivot) |

### 4.4 Relationship map (Eloquent)

```
User 1──0..1 Patient
Patient 1──∞ Child
Patient 1──∞ MaternalRecord        Child 1──∞ Vaccination
Patient 1──∞ Appointment            Child 1──∞ GrowthRecord
User (rch_user_id / created_by) ──∞ Appointment   ──∞ change requests
Appointment 1──∞ AppointmentChangeRequest
Child ∞──∞ Badge (via child_badges, with awarded_at/seen_at)
User ∞──∞ Activity (spatie causes/logs)
```

### 4.5 Domain constants

* **Vaccine schedule** (`config/vaccine-schedule.php`): BCG(1@birth) · OPV(4: birth, w6, w10, w14) · IPV(1@w14) · DTP-HepB-Hib(3: w6/w10/w14) · PCV13(3: w6/w10/w14) · Rotarix·(2: w6/w10) · MR(2: m9/m18). Total 16 doses.
* **Vitamin A milestones**: months 6,12,18,24,30,36,42,48,54 · **Deworming**: 12,18,24,30,36,42,48,54.
* **Summary weighting**: vaccinations 35%, vitamin A 15%, deworming 15%, growth 35%.

---

## 5. Mobile App Status (Android)

### 5.1 Stack & build config

| Item | Value |
|---|---|
| `applicationId` / namespace | `com.dhrs.app` |
| min / target / compile SDK | 26 / 34 / 34 |
| Kotlin / AGP | 1.9.22 / 8.2.2 |
| UI | Compose BOM 2024.02.00, Material 3, Navigation-Compose 2.7.7 |
| Network | Retrofit 2.9.0, Moshi 1.15.0, OkHttp 4.12.0 (logging interceptor, auth interceptor adds `Bearer` + `Accept: application/json`) |
| Storage | DataStore Preferences (`TokenManager`, `LanguageManager`) |
| Others | Coil (avatars), AppCompat (locale), Nunito font (`OFL-Nunito.txt`) |
| API base URL | BuildConfig `API_BASE_URL`; default **`http://192.168.100.179:8005/api/`** (emulator override `-PapiBaseUrl=http://10.0.2.2:8005/api/`); cleartext traffic enabled in manifest (dev only) |

### 5.2 Screens & destinations (`ui/navigation/NavGraph.kt`)

| Route | Screen | Role | Purpose |
|---|---|---|---|
| `login` | `LoginScreen` | all | Email/password login; routes rch/secretary→`rch_home`, admin→`home`, parent→`home` |
| `home` | `HomeScreen` | parent (also admin fallback) | Dashboard: patient card, quick links |
| `rch_home` | `RchHomeScreen` | rch/secretary | Today's appointments, children, stats (Vaccinations/Stats buttons currently no-op) |
| `health_records` | `HealthRecordsScreen` | parent | Maternal records list |
| `my_children` | `MyChildrenScreen` | parent | Children list, taps into health card |
| `child_health_card/{childId}` | `ChildHealthCardScreen` (+ `ChildDataEntrySheet`) | parent read; **rch staff sees data-entry sheet** | Health summary, badges, PDF download, per-schedule data entry |
| `appointments` | `AppointmentsScreen` | parent | List + submit change/cancel request |
| `notifications` | `NotificationsScreen` | parent | Inbox + mark-all-read |
| `account` | `AccountScreen` | all | Profile, avatar upload, language toggle, logout |

### 5.3 API ↔ Backend alignment

All 8 Retrofit interfaces map 1:1 to implemented endpoints in `routes/api.php` (see section 3.7):
`AuthApi` (login/logout/me), `PatientApi` (patient), `MaternalRecordsApi`, `ChildrenApi`, `ChildHealthSummaryApi` (summary, pdf, **POST** vaccinations/growth/vitamin/deworming), `AppointmentsApi` (GET + request-change), `NotificationsApi`, `ProfileApi` (picture upload). **All wired endpoints are present server-side.** ✅

### 5.4 Localization status

* Resources: `res/values/strings.xml` (**184** keys) vs `res/values-sw/strings.xml` (**169** keys).
* ⚠️ **15 keys missing from Swahili**, all belonging to the appointment change-request feature:
  `request_change`, `change_requested`, `approved_updated`, `request_declined`, `reason`, `reason_cancel`, `reason_reschedule_conflict`, `reason_reschedule_distance`, `reason_other`, `custom_reason`, `requested_date`, `requested_date_hint`, `submit_request`, `ok`, `cancel`.
* `LanguageManager` + `LanguageViewModel` + `locale_config.xml` + AppCompat locale wiring exist; most composables still render **hardcoded strings** rather than `stringResource(...)`, so runtime toggling is inconsistent across screens.

### 5.5 Mobile gaps / known issues

1. **🔴 Critical — RCH data entry is unreachable.** `ChildHealthCardScreen` only shows the `ChildDataEntrySheet` when the stored role is `rch`, but the API login (`AuthController@login`) **rejects every non-parent role** (`This app is for parent accounts only.`). RCH staff cannot authenticate on the device, so the POST data-entry flow (which *does* exist server-side under `role:rch`) can never be exercised. Either split login by role gate or add an RCH-authenticated route.
2. **🟡 Language toggle incomplete** — 15 missing Swahili keys + hardcoded UI strings (section 5.4).
3. **🟡 Hardcoded API host** — `192.168.100.179:8005` baked as default; needs env/flavor management for production plus HTTPS (currently cleartext).
4. **🟡 RCH home placeholders** — "Vaccinations" and "Statistics" buttons navigate to empty lambdas (`NavGraph.kt:120-121`).
5. **🟢 No offline/caching layer** — everything is live-fetch via Retrofit; no Room/local persistence.
6. **🟢 No app icon differentiation** — uses default launcher mipmaps (custom vector foreground present).
7. Not verified: an actual Gradle build/install and device run in this session (no build was executed).

---

## 6. Overall Status Summary

| Area | Status | Notes |
|---|---|---|
| Laravel web portal (all 4 roles) | ✅ Complete | All routes/controllers/views present; earlier gaps already closed (RCH maternal-record & vaccination `show`, secretary appointment `show`, API POST rch endpoints all now implemented) |
| Admin (users, reports PDF/XLSX, activity log, impersonation) | ✅ Complete | |
| RCH workflow (patients, children, records, vaccinations, growth/vitamin/deworming, appointments) | ✅ Complete | Growth record has no edit/show — acceptable |
| Secretary (patients, appointments, change-request approvals) | ✅ Complete | |
| Parent web portal + PDFs | ✅ Complete | |
| Health summary / badges / gamification | ✅ Complete | Services, observers, seeder, notifications, tests |
| Reminders (appointment/vaccination) + SMS | ✅ Complete | SMS is **simulated** (no real gateway wired) |
| REST API for mobile | ✅ Complete | Parent read + RCH write endpoints all defined |
| Android app | ⚠️ Mostly built | All screens/APIs wired; **RCH data entry unusable in practice** (login gate), 15 missing Swahili strings, hardcoded dev API host |
| Testing | ✅ Adequate | Pest feature/unit coverage for major features |
| Persisted config | ⚠️ Watchout | `.env` set to **MySQL**; also a `database/database.sqlite` ships in repo — ensure the intended engine is provisioned |

### Legend & key recommendations

* ✅ Complete · ⚠️ Partial / minor · 🔴 a real functional gap
* **Priority 1**: allow RCH-staff token login (or split mobile login) so the built-in data-entry sheet works.
* **Priority 2**: finish Swahili translations and migrate hardcoded composable strings to `stringResource`.
* **Priority 3**: replace simulated `SmsService` with a real gateway; move API host to config/flavors and enable HTTPS.