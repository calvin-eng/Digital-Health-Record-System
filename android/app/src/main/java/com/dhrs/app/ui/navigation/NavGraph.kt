package com.dhrs.app.ui.navigation

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.ChildCare
import androidx.compose.material.icons.filled.Description
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.ChildCare
import androidx.compose.material.icons.outlined.Description
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.res.stringResource
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.navArgument
import com.dhrs.app.DHRSApplication
import com.dhrs.app.BuildConfig
import com.dhrs.app.R
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.ChildHealthRepository
import com.dhrs.app.repository.ChildrenRepository
import com.dhrs.app.repository.MaternalRecordsRepository
import com.dhrs.app.repository.NotificationsRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.repository.ProfileRepository
import com.dhrs.app.repository.TreatmentRequestsRepository
import com.dhrs.app.ui.screens.AccountScreen
import com.dhrs.app.ui.screens.AppointmentDetailScreen
import com.dhrs.app.ui.screens.AppointmentsScreen
import com.dhrs.app.ui.screens.ChangePasswordScreen
import com.dhrs.app.ui.screens.ChildHealthCardScreen
import com.dhrs.app.ui.screens.EditProfileScreen
import com.dhrs.app.ui.screens.HealthRecordsScreen
import com.dhrs.app.ui.screens.HelpScreen
import com.dhrs.app.ui.screens.HomeScreen
import com.dhrs.app.ui.screens.LoginScreen
import com.dhrs.app.ui.screens.MyChildrenScreen
import com.dhrs.app.ui.screens.NotificationsScreen
import com.dhrs.app.ui.screens.TreatmentRequestScreen
import com.dhrs.app.ui.screens.PrivacyScreen
import com.dhrs.app.ui.screens.RecordDetailScreen
import com.dhrs.app.ui.screens.AboutScreen
import com.dhrs.app.ui.theme.BottomNavBar
import com.dhrs.app.ui.theme.BottomNavItem
import com.dhrs.app.ui.theme.LocalThemeActions
import com.dhrs.app.ui.theme.ThemeActions
import com.dhrs.app.ui.viewmodel.AccountViewModel
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel
import com.dhrs.app.ui.viewmodel.ChangePasswordViewModel
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel
import com.dhrs.app.ui.viewmodel.EditProfileViewModel
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel
import com.dhrs.app.ui.viewmodel.HomeViewModel
import com.dhrs.app.ui.viewmodel.LoginViewModel
import com.dhrs.app.ui.viewmodel.MyChildrenViewModel
import com.dhrs.app.ui.viewmodel.NotificationsViewModel
import com.dhrs.app.ui.viewmodel.TreatmentRequestViewModel
import kotlinx.coroutines.launch

object Routes {
    const val LOGIN = "login"
    const val HOME = "home"
    const val HEALTH_RECORDS = "health_records"
    const val RECORD_DETAIL = "record_detail/{recordId}"
    const val MY_CHILDREN = "my_children"
    const val CHILD_HEALTH_CARD = "child_health_card/{childId}"
    const val APPOINTMENTS = "appointments"
    const val APPOINTMENT_DETAIL = "appointment_detail/{appointmentId}"
    const val NOTIFICATIONS = "notifications"
    const val TREATMENT_REQUEST = "treatment_request"
    const val ACCOUNT = "account"
    const val EDIT_PROFILE = "edit_profile"
    const val CHANGE_PASSWORD = "change_password"
    const val HELP = "help"
    const val PRIVACY = "privacy"
    const val ABOUT = "about"

    fun childHealthCard(childId: Int) = "child_health_card/$childId"
    fun appointmentDetail(appointmentId: Int) = "appointment_detail/$appointmentId"
    fun recordDetail(recordId: Int) = "record_detail/$recordId"
}

@Composable
fun NavGraph(
    navController: NavHostController,
    app: DHRSApplication,
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {},
    darkTheme: Boolean = false,
    onToggleDarkTheme: () -> Unit = {},
    startDestination: String = Routes.LOGIN
) {
    val authRepository = AuthRepository(app.networkModule.authApi, app.tokenManager)
    val scope = rememberCoroutineScope()

    val backStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = backStackEntry?.destination?.route

    val bottomTabItems = listOf(
        BottomNavItem(
            route = Routes.HOME,
            label = stringResource(R.string.home),
            filledIcon = Icons.Filled.Home,
            outlineIcon = Icons.Outlined.Home
        ),
        BottomNavItem(
            route = Routes.HEALTH_RECORDS,
            label = stringResource(R.string.records),
            filledIcon = Icons.Filled.Description,
            outlineIcon = Icons.Outlined.Description
        ),
        BottomNavItem(
            route = Routes.MY_CHILDREN,
            label = stringResource(R.string.children),
            filledIcon = Icons.Filled.ChildCare,
            outlineIcon = Icons.Outlined.ChildCare
        ),
        BottomNavItem(
            route = Routes.APPOINTMENTS,
            label = stringResource(R.string.appointments),
            filledIcon = Icons.Filled.CalendarMonth,
            outlineIcon = Icons.Outlined.CalendarMonth
        ),
        BottomNavItem(
            route = Routes.ACCOUNT,
            label = stringResource(R.string.account),
            filledIcon = Icons.Filled.Person,
            outlineIcon = Icons.Outlined.Person
        )
    )

    fun navigateToTab(route: String) {
        navController.navigate(route) {
            popUpTo(navController.graph.findStartDestination().id) { saveState = true }
            launchSingleTop = true
            restoreState = true
        }
    }

    CompositionLocalProvider(
        LocalThemeActions provides ThemeActions(
            isDark = darkTheme,
            onToggleDarkTheme = onToggleDarkTheme
        ),
        LocalCurrentRoute provides currentRoute,
        LocalDrawerActions provides DrawerActions(
            onNavigate = ::navigateToTab,
            onSignOut = {
                scope.launch {
                    authRepository.logout()
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                }
            },
            onHelp = { navController.navigate(Routes.HELP) },
            onPrivacy = { navController.navigate(Routes.PRIVACY) },
            onAbout = { navController.navigate(Routes.ABOUT) }
        )
    ) {
        NavHost(navController = navController, startDestination = startDestination) {
        composable(Routes.LOGIN) {
            val viewModel = viewModel<LoginViewModel>(
                factory = LoginViewModel.Factory(
                    authRepository,
                    app.serverUrlManager.takeIf { BuildConfig.ALLOW_CUSTOM_API_URL }
                )
            )
            LoginScreen(
                onLoginSuccess = { role ->
                    // Mobile app is parent-only. Only parent role should reach here.
                    val destination = when (role) {
                        "parent" -> Routes.HOME
                        else -> Routes.LOGIN // fallback - non-parent roles are rejected at login
                    }
                    navController.navigate(destination) {
                        popUpTo(Routes.LOGIN) { inclusive = true }
                    }
                },
                viewModel = viewModel
            )
        }

        composable(Routes.HOME) {
            val viewModel = viewModel<HomeViewModel>(
                factory = HomeViewModel.Factory(
                    PatientRepository(app.networkModule.patientApi, app.tokenManager),
                    AppointmentsRepository(app.networkModule.appointmentsApi, app.tokenManager),
                    NotificationsRepository(app.networkModule.notificationsApi, app.tokenManager),
                    MaternalRecordsRepository(app.networkModule.maternalRecordsApi, app.tokenManager),
                    authRepository,
                    app.notificationUnreadStore,
                    app.notificationSystemPresenter
                )
            )
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                HomeScreen(
                    onNavigateToHealthRecords = { navController.navigate(Routes.HEALTH_RECORDS) },
                    onNavigateToMyChildren = { navController.navigate(Routes.MY_CHILDREN) },
                    onNavigateToAppointments = { navController.navigate(Routes.APPOINTMENTS) },
                    onNavigateToTreatmentRequest = { navController.navigate(Routes.TREATMENT_REQUEST) },
                    onNavigateToNotifications = { navController.navigate(Routes.NOTIFICATIONS) },
                    onNavigateToAccount = { navController.navigate(Routes.ACCOUNT) },
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        // RCH role and screens are web-only. RCH route intentionally removed from mobile navigation.

        composable(Routes.HEALTH_RECORDS) {
            val viewModel = viewModel<HealthRecordsViewModel>(
                factory = HealthRecordsViewModel.Factory(
                    MaternalRecordsRepository(app.networkModule.maternalRecordsApi, app.tokenManager)
                )
            )
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                HealthRecordsScreen(
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    onRecordClick = { recordId ->
                        navController.navigate(Routes.recordDetail(recordId))
                    },
                    onBack = null,
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        composable(
            route = Routes.RECORD_DETAIL,
            arguments = listOf(navArgument("recordId") { type = NavType.IntType })
        ) { backStackEntry ->
            val recordId = backStackEntry.arguments?.getInt("recordId") ?: return@composable

            val viewModel = viewModel<HealthRecordsViewModel>(
                factory = HealthRecordsViewModel.Factory(
                    MaternalRecordsRepository(app.networkModule.maternalRecordsApi, app.tokenManager)
                )
            )
            RecordDetailScreen(
                recordId = recordId,
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.MY_CHILDREN) {
            val viewModel = viewModel<MyChildrenViewModel>(
                factory = MyChildrenViewModel.Factory(
                    ChildrenRepository(app.networkModule.childrenApi, app.tokenManager)
                )
            )
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                MyChildrenScreen(
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    onChildClick = { childId ->
                        navController.navigate(Routes.childHealthCard(childId))
                    },
                    onBack = null,
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        composable(
            route = Routes.CHILD_HEALTH_CARD,
            arguments = listOf(navArgument("childId") { type = NavType.IntType })
        ) { backStackEntry ->
            val childId = backStackEntry.arguments?.getInt("childId") ?: return@composable

            // Mobile is parent-only; this screen is read-only for parents.
            val viewModel = viewModel<ChildHealthCardViewModel>(
                factory = ChildHealthCardViewModel.Factory(
                    ChildHealthRepository(app.networkModule.childHealthSummaryApi, app.tokenManager)
                )
            )
            ChildHealthCardScreen(
                childId = childId,
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.APPOINTMENTS) {
            val viewModel = viewModel<AppointmentsViewModel>(
                factory = AppointmentsViewModel.Factory(
                    AppointmentsRepository(app.networkModule.appointmentsApi, app.tokenManager)
                )
            )
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                AppointmentsScreen(
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    onAppointmentClick = { appointment ->
                        navController.navigate(Routes.appointmentDetail(appointment.id))
                    },
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        composable(
            route = Routes.APPOINTMENT_DETAIL,
            arguments = listOf(navArgument("appointmentId") { type = NavType.IntType })
        ) { backStackEntry ->
            val appointmentId = backStackEntry.arguments?.getInt("appointmentId") ?: return@composable

            val viewModel = viewModel<AppointmentsViewModel>(
                factory = AppointmentsViewModel.Factory(
                    AppointmentsRepository(app.networkModule.appointmentsApi, app.tokenManager)
                )
            )
            AppointmentDetailScreen(
                appointmentId = appointmentId,
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.NOTIFICATIONS) {
            val viewModel = viewModel<NotificationsViewModel>(
                factory = NotificationsViewModel.Factory(
                    NotificationsRepository(app.networkModule.notificationsApi, app.tokenManager),
                    app.notificationUnreadStore,
                    app.notificationSystemPresenter
                )
            )
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                NotificationsScreen(
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    onBack = null,
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        composable(Routes.TREATMENT_REQUEST) {
            val viewModel = viewModel<TreatmentRequestViewModel>(
                factory = TreatmentRequestViewModel.Factory(
                    TreatmentRequestsRepository(app.networkModule.treatmentRequestsApi, app.tokenManager)
                )
            )
            TreatmentRequestScreen(
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.ACCOUNT) { backStackEntry ->
            val viewModel = viewModel<AccountViewModel>(
                factory = AccountViewModel.Factory(
                    authRepository,
                    ProfileRepository(app.networkModule.profileApi),
                    PatientRepository(app.networkModule.patientApi, app.tokenManager)
                )
            )
            LaunchedEffect(Unit) {
                if (backStackEntry.savedStateHandle.get<Boolean>("profile_updated") == true) {
                    viewModel.refresh()
                    backStackEntry.savedStateHandle["profile_updated"] = false
                }
            }
            TabScaffold(
                items = bottomTabItems,
                currentRoute = currentRoute,
                onNavigateTab = ::navigateToTab
            ) {
                AccountScreen(
                    onLoggedOut = {
                        navController.navigate(Routes.LOGIN) {
                            popUpTo(0) { inclusive = true }
                        }
                    },
                    onBack = null,
                    onEditProfile = { navController.navigate(Routes.EDIT_PROFILE) },
                    onChangePassword = { navController.navigate(Routes.CHANGE_PASSWORD) },
                    viewModel = viewModel,
                    currentLanguage = currentLanguage,
                    onToggleLanguage = onToggleLanguage
                )
            }
        }

        composable(Routes.EDIT_PROFILE) {
            val viewModel = viewModel<EditProfileViewModel>(
                factory = EditProfileViewModel.Factory(
                    authRepository,
                    app.networkModule.profileApi
                )
            )
            EditProfileScreen(
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onSaved = {
                    navController.previousBackStackEntry?.savedStateHandle?.set("profile_updated", true)
                    navController.popBackStack()
                },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.CHANGE_PASSWORD) {
            val viewModel = viewModel<ChangePasswordViewModel>(
                factory = ChangePasswordViewModel.Factory(app.networkModule.profileApi)
            )
            ChangePasswordScreen(
                onBack = { navController.popBackStack() },
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onSaved = { navController.popBackStack() },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.HELP) {
            HelpScreen(
                onBack = { navController.popBackStack() },
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.PRIVACY) {
            PrivacyScreen(
                onBack = { navController.popBackStack() },
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(Routes.ABOUT) {
            AboutScreen(
                onBack = { navController.popBackStack() },
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }
        }
    }
}

@Composable
private fun TabScaffold(
    items: List<BottomNavItem>,
    currentRoute: String?,
    onNavigateTab: (String) -> Unit,
    content: @Composable () -> Unit
) {
    Scaffold(
        bottomBar = {
            BottomNavBar(
                items = items,
                currentRoute = currentRoute,
                onNavigate = { onNavigateTab(it.route) }
            )
        }
    ) { padding ->
        Box(modifier = Modifier.fillMaxSize().padding(padding)) {
            content()
        }
    }
}
