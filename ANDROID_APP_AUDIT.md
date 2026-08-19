# DHRS Android App — Code Audit

Audit of `android/app/src/main/java/com/dhrs/app/`. Documentation only; no code was changed.

**Stack:** Kotlin, Jetpack Compose (BOM 2024.02.00 / Material 3), Navigation Compose, Retrofit 2 + Moshi, OkHttp, Coroutines, DataStore Preferences, Coil. Min SDK 26, target 34. Build flavors `dev` / `staging` / `prod` (`android/app/build.gradle.kts`).

---

## 1. Screens (`ui/screens/*.kt`)

All paths below are relative to `java/com/dhrs/app/ui/screens/`.

### LoginScreen.kt
- **Purpose:** Sign-in gate. Only entry point of the app (`startDestination = Routes.LOGIN`).
- **Data displayed:** Email/password fields; optional dev-only Server URL field; inline error text; DHRS logo + app name/tagline over a blue rounded header.
- **User actions:**
  - Enter email/password → Sign In (spinner in button while loading).
  - 5 long-presses on the logo reveal the **Server URL** field (**debug builds only** — `LoginViewModel.revealServerUrlField()`, gated by `BuildConfig.DEBUG`).
  - Non-parent roles are rejected with a "web portal only" message.
- **No empty state** (not applicable).

### HomeScreen.kt
- **Purpose:** Landmark dashboard for parents.
- **Data displayed:** Time-based greeting (Good morning/afternoon/evening + first name), patient card (initials avatar, full name, Patient ID `reg_number` chip), "Quick Access" 2-column grid (5 shortcuts), upcoming appointment card, logout button.
- **User actions:** Navigate to Health Records / My Children / Appointments / Notifications / Account; tap patient card → Account; "View all" / upcoming appointment → Appointments; Logout (confirm dialog); open drawer (menu icon); toggle EN/SW (header pill).

### HealthRecordsScreen.kt
- **Purpose:** Maternal health records list + progress summary. (New "Maternal Visits" card added this work session.)
- **Data displayed:** Search bar + visit-type filter; **MaternalProgressCard** (`MaternalProgressCard`, line 295) showing category chip (Antenatal/Postnatal), `X of Y recommended … visits`, progress bar, Complete chip, and next-visit row (confirmed `upcoming_appointment` vs `estimated_next_visit` vs `no_next_visit_scheduled`); list of `RecordCard` items (visit type, date, gestation, weight/BP/diagnosis stats, notes, View Details).
- **User actions:** Search (by visit type/diagnosis/notes), filter by visit type (dropdown), open record detail.

### RecordDetailScreen.kt
- **Purpose:** Full details for one maternal record.
- **Data displayed:** Visit type + date chips; labeled rows — date, visit type, gestation (weeks), weight (kg), BP, hemoglobin, diagnosis, treatment, notes.
- **User actions:** Back; drawer; language toggle. Read-only.

### MyChildrenScreen.kt
- **Purpose:** List of the parent's children.
- **Data displayed:** "Children are a blessing" banner, `ChildCard` rows (initials avatar, name, DOB, age-months chip, gender).
- **User actions:** Tap a child → child health card; drawer; language toggle.

### ChildHealthCardScreen.kt (largest screen, ~1124 lines)
- **Purpose:** Immunization/growth child health card (Clinic Card replica).
- **Data displayed:** Identity card (name, DOB, age, gender, birth weight); **BADGES** horizontal strip (`BadgePill` LazyRow); expandable sections — **VISITS** (`VisitLogTableCard` horizontal table with date/weight/status headers), **VACCINATIONS** (per-vaccine grouped `DoseRow` checklist w/ Completed/Overdue/Due/Pending chips), **VITAMIN A & DEWORMING** (month pill checklists with ✓/!/○ indicators), **OVERALL PROGRESS** (circular % rung + 3 mini progress bars + visit count).
- **User actions:** Expand/collapse sections; **RCH-staff data entry FAB (bottom sheet w/ 4 tabs: Vaccination, Growth Visit, Vitamin A, Deworming)** — but `isRchStaff` is hard-forced to `false` in `NavGraph.kt:285-289`, so the FAB is **inert in the app**; badge celebration dialog; snackbars for save results.
- **Empty-state per section:** `EmptyState()` for no badges/visits/vaccines, and `child_too_young` for vitamin/deworming.

### AppointmentsScreen.kt
- **Purpose:** Appointment list with status tabs.
- **Data displayed:** `AppointmentTab` (All / Upcoming / Completed / Cancelled), `AppointmentRow` cards (datetime, type, staff label, StatusChip).
- **User actions:** Filter tabs; tap a row → detail.

### AppointmentDetailScreen.kt
- **Purpose:** Appointment summary + change-request flow.
- **Data displayed:** Summary card (datetime, type, status chip, staff, notes), Change Request card (existing request status chip + reason + custom reason), success/error banners (auto-clear after 3.5s).
- **User actions:** "Request Change" → bottom sheet with reason dropdown (Cancel / Reschedule-Conflict / Reschedule-Distance / Other), custom-reason text (for Other), **Material DatePicker** for requested date (for reschedule) → Submit.

### NotificationsScreen.kt
- **Purpose:** Parent notifications feed.
- **Data displayed:** Notification rows (bold when unread, colored unread dot by type — approved change = Success, else Info), created timestamp.
- **User actions:** "Mark all as read" (disabled when empty).

### AccountScreen.kt
- **Purpose:** Profile + attendance badge + settings.
- **Data displayed:** `ProfileCard` (avatar image or initials, name, reg no, phone, email), `AttendanceBadgeCard` (tier medal emoji + 5-star row + attendance %), Settings rows.
- **User actions:** Tap avatar → photo bottom sheet (View/Change/Remove photo via Coil `AsyncImage` + image picker); Edit Profile; Change Password; Logout (direct, no confirm dialog — unlike Home); photo viewer dialog.

### EditProfileScreen.kt
- **Purpose:** Edit name/email/phone.
- **Data displayed:** Pre-filled form from cached user (DataStore). Field-level validation (`supportingText` errors).
- **User actions:** Edit fields; Save (disabled while saving); success snackbar → pops back with `profile_updated` flag so Account refreshes (`NavGraph.kt:396-401, 437-439`).

### ChangePasswordScreen.kt
- **Purpose:** Change password.
- **Data displayed:** Current / New / Confirm password with show-hide toggles and field-level errors (min 8 chars, match check).
- **User actions:** Save → success snackbar → back; no data-entry beyond 3 fields.

---

## 2. Navigation Graph (`ui/navigation/NavGraph.kt`)

`Routes` object (`NavGraph.kt:69-86`), single `NavHost` starting at `LOGIN`.

| Route | Path | Reached by | Back-stack behavior |
|---|---|---|---|
| `login` | `login` | App start; logout from anywhere | `popUpTo(LOGIN) inclusive` on login; logout uses `popUpTo(0) inclusive` |
| `home` | `home` | Login (parent); bottom tab | tab |
| `health_records` | `health_records` | bottom tab / home shortcut | tab |
| `record_detail/{recordId}` | `record_detail/{id}` | Records screen | push, back pops |
| `my_children` | `my_children` | bottom tab / home shortcut | tab |
| `child_health_card/{childId}` | `child_health_card/{id}` | My Children | push |
| `appointments` | `appointments` | bottom tab / home shortcut | tab |
| `appointment_detail/{appointmentId}` | `appointment_detail/{id}` | Appointments | push |
| `notifications` | `notifications` | home shortcut | tab |
| `account` | `account` | bottom tab | tab |
| `edit_profile` | `edit_profile` | Account | push |
| `change_password` | `change_password` | Account | push |

**Tab scaffold** (`TabScaffold`, `NavGraph.kt:467-487`): top-level tab routes are wrapped in `Scaffold` + `BottomNavBar` with 5 `BottomNavItem`s (Home, Records, Children, Appointments, Account — `NavGraph.kt:100-131`). Detail/edit/change-password/login are NOT tabs.

**Role reachability (mobile is parent-only):**
- Non-parent role → login rejected; even a stored non-parent token is ignored (Child screen hard-resets `isRchStaff = false`, `NavGraph.kt:285-289`).
- Comment at `NavGraph.kt:195`: RCH/screens are web-only; RCH route intentionally removed.

**Entry/exit:** Auth state changes expressed via `onLoggedOut` callback on every screen → `navController.navigate(LOGIN) { popUpTo(0) { inclusive = true } }`. `onLoginSuccess(role)` → `HOME` for `"parent"`.

**Notable:** no deep-link handling; every route is reachable from back-stack only — there is no session-persistence auto-restore (see §6).

---

## 3. Reusable Components (`ui/theme/*.kt`)

| Component | File | Used by |
|---|---|---|
| `CurvedHeader` (rounded blue shell w/ logo, optional menu or back, EN/SW pill) | `CurvedHeader.kt` | All top-level tab screens + detail screens (not ChildHealthCard) |
| `DHRSAppBar` (Material TopAppBar w/ avatar slot + logo + lang pill) | `Theme.kt:108-207` | **Only** ChildHealthCardScreen (avatar not passed → falls back to `?` placeholder) |
| `ClinicalCard` (bordered card) | `Theme.kt:88-106` | SectionCard; ChildHealthCard IdentityCard/error |
| `SectionCard` (titled clinical card) | `SectionCard.kt` | Everywhere — all list rows, panels, banners |
| `StatusChip` + `StatusVariant` (dot + label chip) | `StatusChip.kt` | Records, progress card, appointments, children, vaccination doses, visit status, change-request |
| `BottomNavBar` + `BottomNavItem` (5-slot; filled=active Primary, outline=inactive) | `BottomNavBar.kt` | `TabScaffold` (NavGraph) |
| `NavIcon` (label + icon + active bar) | `NavIcon.kt` | Declared; **not referenced by any screen** (superseded by BottomNavBar) — unused export |
| `PrimaryButton` / `SecondaryButton` / `DestructiveButton` / `DangerFilledButton` | `DHRSButton.kt` | EditProfile, ChangePassword, AppointmentDetail, Notifications, Home (logout), ChildHealthCard (save) |
| `AppDrawerHost` + `AppDrawerContent` (modal drawer) | `navigation/AppDrawer.kt` | All tab/detail screens; contains Language / Help & Support / Privacy Policy / About rows |

**Design tokens** live in `Color.kt` (brand Primary/Dark/Tint, Secondary, neutrals AppBg/Surface/Border/Text*, statuses Success/Warning/Danger/Info + *Bg, legacy aliases `MedicalBlue` etc., status aliases, badge-tier gold/silver/bronze).

`SecondaryButton` and `DestructiveButton` are defined but I found no callers; `NavIcon` likewise (only `PrimaryButton` and `DangerFilledButton` are wired in).

---

## 4. API Integration

Retrofit services are created in `data/remote/NetworkModule.kt:98-105`; repositories in `repository/`; JSON via Moshi (`KotlinJsonAdapterFactory`). All DTOs under `data/remote/dto/`.

| HTTP | Endpoint | API interface | Repository / caller | Triggered from |
|---|---|---|---|---|
| POST | `login` | `AuthApi` | `AuthRepository.login` | LoginViewModel.login |
| POST | `logout` | `AuthApi` | `AuthRepository.logout` | Home logout, Account logout, Login (role rejection) |
| GET | `me` | `AuthApi` | — | **Defined, never called** |
| GET | `patient` | `PatientApi` | `PatientRepository.getPatient` | HomeViewModel.loadPatient; AccountViewModel.loadProfile **→ Home, Account** |
| GET | `maternal-records` | `MaternalRecordsApi` | `MaternalRecordsRepository.getRecords` | HealthRecordsViewModel.loadData **→ HealthRecords, RecordDetail** |
| GET | `patient/maternal-progress` | `MaternalRecordsApi` | `MaternalRecordsRepository.getProgress` | HealthRecordsViewModel.loadData **→ HealthRecords** (new) |
| GET | `children` | `ChildrenApi` | `ChildrenRepository.getChildren` | MyChildrenViewModel **→ MyChildren** |
| GET | `children/{child}/health-summary` | `ChildHealthSummaryApi` | `ChildHealthRepository.getHealthSummary` | ChildHealthCardViewModel.loadSummary **→ ChildHealthCard** |
| POST | `children/{child}/vaccinations` | `ChildHealthSummaryApi` | `ChildHealthRepository.createVaccination` | ChildHealthCardViewModel.createVaccination |
| POST | `children/{child}/growth-records` | `ChildHealthSummaryApi` | `ChildHealthRepository.createGrowthRecord` | ChildHealthCardViewModel.createGrowthRecord |
| POST | `children/{child}/vitamin-records` | `ChildHealthSummaryApi` | `ChildHealthRepository.createVitaminRecord` | ChildHealthCardViewModel.createVitaminRecord |
| POST | `children/{child}/deworming-records` | `ChildHealthSummaryApi` | `ChildHealthRepository.createDewormingRecord` | ChildHealthCardViewModel.createDewormingRecord |
| GET | `appointments` | `AppointmentsApi` | `AppointmentsRepository.getAppointments` | HomeViewModel (upcoming); AppointmentsViewModel **→ Home, Appointments, AppointmentDetail** |
| POST | `appointments/{id}/request-change` | `AppointmentsApi` | `AppointmentsRepository.requestChange` | AppointmentsViewModel.requestChange **→ AppointmentDetail** |
| GET | `notifications` | `NotificationsApi` | `NotificationsRepository.getNotifications` | NotificationsViewModel **→ Notifications** |
| POST | `notifications/read` | `NotificationsApi` | `NotificationsRepository.markAllRead` | NotificationsViewModel.markAllRead |
| POST | `profile/picture` | `ProfileApi` | — (direct in VM) | AccountViewModel.uploadProfilePicture |
| DELETE | `profile/picture` | `ProfileApi` | — (direct in VM) | AccountViewModel.deleteProfilePicture |
| GET | `badge` | `ProfileApi` | — (direct in VM) | AccountViewModel.loadBadge |
| PUT | `profile` | `ProfileApi` | — (direct in VM) | EditProfileViewModel.save |
| POST | `profile/change-password` | `ProfileApi` | — (direct in VM) | ChangePasswordViewModel.save |

**New endpoint note:** `GET patient/maternal-progress` was added this session; success body may be `null` (handled as `Resource<MaternalProgressResponse?>`). `maternalRecordsApi` already existed in NetworkModule, so no module change was needed.

---

## 5. State Management Pattern

**Pattern (dominant):**
1. `sealed interface Resource<out T>` — `Loading` / `Success(data)` / `Error(message)` (`util/Resource.kt`).
2. Each feature has a `Repository` returning `Resource<…>` from suspend calls.
3. Each feature has a `ViewModel` exposing `MutableStateFlow<XxxUiState>` → `StateFlow` (via `asStateFlow`), immutable `data class` UI state, a `Factory : ViewModelProvider.Factory`, mutations through `copy(...)` (or `update {}` in AppointmentsViewModel).
4. Screens collect with `collectAsState()`.
5. ViewModels created via `viewModel(factory = …)` in NavGraph; repositories constructed inline per callback.
6. **401 → token cleared in repository → VM sets `isLoggedOut` → screen calls `onLoggedOut()` → navigate to LOGIN.**

**Consistencies:** all 12 ViewModels use MutableStateFlow/StateFlow + Factory; repositories uniformly map 200/401/other/exceptions.

**Inconsistencies / deviations:**
- `AccountViewModel`, `EditProfileViewModel`, `ChangePasswordViewModel` call `ProfileApi` **directly inside the ViewModel** (raw Retrofit `Response`, try/catch), bypassing the `Resource` + repository pattern used by the 6 repository-backed features.
- `NotificationsRepository.markAllRead` does **not** clear token on 401 / does not return the `isLoggedOut` marker (it returns generic "Failed to mark as read"), so a 401 here does not log the user out.
- `AccountViewModel.loadBadge` swallows exceptions (`Log.e`) and only sets `isLoggedOut` on 401 — no error surfaced.
- String literals in VMs are hardcoded (English or Swahili): e.g., `ChildHealthCardViewModel` save-success messages are **Swahili literals** ("Chanjo imehifadhiwa", …), `AccountViewModel` uses "Hitilafu ya kupakia picha". These are not localized resources.
- `MyChildrenViewModel`/`NotificationsViewModel`/`HealthRecordsViewModel` use `_uiState.value = …` full-replace, `AppointmentsViewModel` uses `_uiState.update { it.copy(...) }` — cosmetically different but equivalent.
- `AccountUiState` has `isLoading` but AccountScreen never gates rendering on it (initial render shows empty name until profile loads).

---

## 6. Authentication Flow

- **Login:** `POST /api/login` (`AuthRepository.login`) → on success persists to DataStore: `auth_token`, `user_role`, `user_name/email/phone`, `avatar_url` (`TokenManager.kt`, store `auth_prefs`).
- **Role gating:** `LoginViewModel.login` rejects any role ≠ `"parent"` (logs out server-side, clears token, shows "Mobile app is for parent users only. Please sign in on the DHRS web portal."). `LoginScreen.onLoginSuccess` maps only `"parent"` → `HOME`.
- **Token injection:** OkHttp `authInterceptor` (`NetworkModule.kt:41-49`) adds `Authorization: Bearer $token` when present.
- **Server URL:** `ServerUrlManager` (store `server_prefs`) persists a runtime base URL — **only editable in dev** (`BuildConfig.ALLOW_CUSTOM_API_URL`), via the hidden login field. `serverUrlInterceptor` rewrites scheme/host/port per request (`NetworkModule.kt:56-75`). Staging/prod ignore it.
- **Session expiry:** repositories return `Error("Session expired. Please login again.")` after `tokenManager.clearToken()`; VMs set `isLoggedOut`; screens `onLoggedOut()` → `navigate(LOGIN) { popUpTo(0) inclusive }`.
- **Logout:** `AuthRepository.logout` best-effort `POST /logout` then clears DataStore.
- **Language:** `LanguageManager` (store `lang_prefs`, en/sw), `LanguageViewModel` + `AppCompatDelegate.setApplicationLocales`, `locale_config.xml` enables both.
- **No session restore:** the app always starts at `LOGIN`. A persisted token is not re-checked on launch — `getMe()` exists but is never wired, and `LoginViewModel.isLoggedIn` only becomes true *after* a fresh successful login. (After logout→login flow the HomeViewModel re-fetches; after app restart the user must sign in again.)

---

## 7. Current Assets

**App icon / launcher (default/stock):**
- Adaptive launcher XML only: `mipmap-anydpi-v26/ic_launcher.xml` + `ic_launcher_round.xml`; raster `ic_launcher*.png` in mdpi→xxxhdpi; default vector `drawable/ic_launcher_foreground.xml` + `ic_launcher_background.xml` (Material default, not branded).
- Brand rasters: `drawable-nodpi/dhrs_logo.png` (login, drawer, app bar) and `drawable-nodpi/logo_header_transparent.png` (CurvedHeader).

**Fonts (bundled):**
- **Inter is the active app font** — `res/font/inter_variable.ttf`, exposed via `res/font/inter.xml` (weights 400/500/600/700) and applied explicitly in `Typography` (`Type.kt:19-24`) so the device system font is never inherited. Scale: body 13–15sp, headings 18–30sp semibold, labels 11–13sp medium.
- **Nunito is bundled but unused** — `res/font/nunito_variable.ttf` + `nunito.xml` (400–800) exist; nothing references `R.font.nunito*` in code.

**Colors / theme:**
- `ui/theme/Color.kt` — full token set (brand Primary `#1D6FA5`, PrimaryDark `#155380`, PrimaryTint `#EAF3FA`, Secondary `#0F9B8E`, neutrals, statuses, legacy aliases, tier colors).
- `ui/theme/Theme.kt` — `lightColorScheme` only (**no dark scheme**; `darkTheme` param ignored), `AppShapes` 8/12/16dp.
- `res/values/themes.xml` — `Theme.DHRS` (AppCompat NoActionBar) + `Theme.DHRS.Starting` splash with `#1D6FA5` background/status/nav bars and `ic_launcher_foreground`.
- `res/values/colors.xml` — near-empty (black/white only); the real palette is Composed.
- Locale: `res/values/strings.xml` (EN) + `res/values-sw/strings.xml` (SW); `res/xml/locale_config.xml` allows en+sw.

---

## 8. Current UI Patterns — Done vs Default

**Styled / tokenized (done in prior sessions):**
- Centralized design tokens in `Color.kt` (brand, neutrals, statuses); screens import tokens instead of raw hex.
- `CurvedHeader` on all non-RCH screens (primary-blue rounded shell, white logo tile, EN/SW pill, filled menu icon).
- `DHRSAppBar` with **avatar slot** (Coil image or initial placeholder) — wired but only used by ChildHealthCard and currently without avatar data.
- Bold/semibold enabled: headings `FontWeight.Bold/SemiBold`, body `Normal`, emphasized data `SemiBold` — consistent with `Type.kt` clinical scale.
- `StatusChip` (colored dot + tinted chip) used across records/progress/appointments/vaccines/visits — replacing plain text statuses.
- **Attendance badge** (Account): medal emoji tier + 5-star row + attendance % — tokenized (TierGold/Silver/Bronze).
- **Badge celebration dialog** + badges section on ChildHealthCard (icon-keyed BadgePill colors).
- Maternal progress card (this session) uses SectionCard + StatusChip + success/pending tokens.

**Still default / unpolished / gaps:**
- **Launcher icon** is the stock Android adaptative icon (no branded foreground).
- **Bottom nav** uses generic Material `Icons.Filled/Outlined` (Home, Description, ChildCare, CalendarMonth, Person) — no brand icons, no unread-badge dot on Notifications tab, no notification-count refresh.
- `NavIcon.kt`, `SecondaryButton`, `DestructiveButton` are defined but unused.
- **Avatar header is not plumbed to the tab screens**: HomeViewModel already carries `avatarUrl` but HomeScreen ignores it (PatientCard shows text initials); `DHRSAppBar` avatar isn't fed in ChildHealthCardScreen (shows `?`).
- Drawer **Help & Support / Privacy Policy / About** are **no-ops** (default empty lambdas in `AppDrawerHost`).
- Vaccine short-descriptions and dose labels are hardcoded Swahili in code (`ChildHealthCardScreen.vaccineDescription/doseLabel`, lines 455–470), not localized strings.
- Visit-log "Return Date" column always renders an em-dash (`ChildHealthCardScreen.kt:446`) even though the API returns `returnDate`.
- `AccountScreen` logout is immediate (no confirm dialog like Home's).
- No dark theme; hardcoded swatches in a couple of spots (`Theme.kt:141` placeholder bg `#0C447C`, splash `#1D6FA5`).

---

## 9. Loading / Empty / Error State Coverage

Legend: ✅ explicit handling · ⚠️ partial · ❌ none/fallback.

| Screen | Loading | Empty | Error |
|---|---|---|---|
| **Login** | ✅ spinner in Sign In button | n/a | ✅ inline red text |
| **Home** | ✅ centered spinner | ⚠️ body only renders when `patient != null` — null patient with no error = blank content; empty upcoming → ✅ "No upcoming appointments" | ✅ DangerBg SectionCard |
| **HealthRecords** | ✅ spinner | ✅ `no_maternal_records`; ✅ `no_records_match`; progress card hidden when `null` | ✅ DangerBg SectionCard |
| **RecordDetail** | ✅ spinner | ⚠️ record not found → ✅ `no_data` DangerBg card (but only after list fetch) | ✅ `no_data` card |
| **MyChildren** | ✅ spinner | ✅ `no_children_registered` centered | ✅ DangerBg SectionCard |
| **ChildHealthCard** | ✅ centered spinner | ✅ per-section `EmptyState` (badges/visits/vaccines/vitamin/deworming) | ✅ ClinicalCard red text; ✅ save snackbar (success/error); ⚠️ `return@Scaffold` when `childInfo`/`summary` null after load (renders nothing) |
| **Appointments** | ✅ spinner | ✅ `no_appointments` centered | ✅ DangerBg SectionCard |
| **AppointmentDetail** | ✅ spinner | 👍 `no_data` DangerBg when id not found | ✅ submit message/error banners (auto-clear 3.5s) |
| **Notifications** | ✅ spinner | ✅ `no_notifications` centered | ✅ DangerBg SectionCard (⚠️ mark-all-read 401 not surfaced as logout) |
| **Account** | ⚠️ `isLoading` exists but never gates the screen (brief empty-name flash); ✅ upload/remove spinners on avatar | n/a (badge absent silently) | ✅ snackbar for `error`/`photoMessage`; ⚠️ badge fetch errors silently logged |
| **EditProfile** | ✅ spinner inside SectionCard while loading | n/a | ✅ per-field `supportingText` + snackbar; ⚠️ top-level `state.error` also snackbar |
| **ChangePassword** | ✅ save button disabled + label stays "Save" (no explicit spinner) | n/a | ✅ per-field `supportingText` + snackbar for non-field errors |

**Cross-cutting gap:** because 401 handling lives in each repository/VM, one failed call only logs out that feature's screen — a 401 on `markAllRead` or avatar upload (handled inline) won't reliably bounce the user to login. Home silently ignores appointments-fetch errors (`else -> { /* null upcoming */ }`, `HomeViewModel.kt:68-70`).