package com.dhrs.app.ui.navigation

import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.navArgument
import com.dhrs.app.DHRSApplication
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.ChildHealthRepository
import com.dhrs.app.repository.ChildrenRepository
import com.dhrs.app.repository.MaternalRecordsRepository
import com.dhrs.app.repository.NotificationsRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.ui.screens.AccountScreen
import com.dhrs.app.ui.screens.AppointmentsScreen
import com.dhrs.app.ui.screens.ChildHealthCardScreen
import com.dhrs.app.ui.screens.HealthRecordsScreen
import com.dhrs.app.ui.screens.HomeScreen
import com.dhrs.app.ui.screens.LoginScreen
import com.dhrs.app.ui.screens.MyChildrenScreen
import com.dhrs.app.ui.screens.NotificationsScreen
import com.dhrs.app.ui.screens.RchHomeScreen
import com.dhrs.app.ui.viewmodel.AccountViewModel
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel
import com.dhrs.app.ui.viewmodel.HomeViewModel
import com.dhrs.app.ui.viewmodel.LoginViewModel
import com.dhrs.app.ui.viewmodel.MyChildrenViewModel
import com.dhrs.app.ui.viewmodel.NotificationsViewModel
import com.dhrs.app.ui.viewmodel.RchHomeViewModel

object Routes {
    const val LOGIN = "login"
    const val HOME = "home"
    const val RCH_HOME = "rch_home"
    const val HEALTH_RECORDS = "health_records"
    const val MY_CHILDREN = "my_children"
    const val CHILD_HEALTH_CARD = "child_health_card/{childId}"
    const val APPOINTMENTS = "appointments"
    const val NOTIFICATIONS = "notifications"
    const val ACCOUNT = "account"

    fun childHealthCard(childId: Int) = "child_health_card/$childId"
}

@Composable
fun NavGraph(
    navController: NavHostController,
    app: DHRSApplication,
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val authRepository = AuthRepository(app.networkModule.authApi, app.tokenManager)

    NavHost(navController = navController, startDestination = Routes.LOGIN) {
        composable(Routes.LOGIN) {
            val viewModel = viewModel<LoginViewModel>(
                factory = LoginViewModel.Factory(authRepository)
            )
            LoginScreen(
                onLoginSuccess = { role ->
                    val destination = when (role) {
                        "rch", "secretary" -> Routes.RCH_HOME
                        "admin" -> Routes.HOME
                        else -> Routes.HOME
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
                    authRepository
                )
            )
            HomeScreen(
                onNavigateToHealthRecords = { navController.navigate(Routes.HEALTH_RECORDS) },
                onNavigateToMyChildren = { navController.navigate(Routes.MY_CHILDREN) },
                onNavigateToAppointments = { navController.navigate(Routes.APPOINTMENTS) },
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

        composable(Routes.RCH_HOME) {
            val viewModel = viewModel<RchHomeViewModel>(
                factory = RchHomeViewModel.Factory(
                    ChildrenRepository(app.networkModule.childrenApi, app.tokenManager),
                    AppointmentsRepository(app.networkModule.appointmentsApi, app.tokenManager),
                    authRepository
                )
            )
            RchHomeScreen(
                onNavigateToMyChildren = { navController.navigate(Routes.MY_CHILDREN) },
                onNavigateToAppointments = { navController.navigate(Routes.APPOINTMENTS) },
                onNavigateToVaccinations = { },
                onNavigateToStats = { },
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

        composable(Routes.HEALTH_RECORDS) {
            val viewModel = viewModel<HealthRecordsViewModel>(
                factory = HealthRecordsViewModel.Factory(
                    MaternalRecordsRepository(app.networkModule.maternalRecordsApi, app.tokenManager)
                )
            )
            HealthRecordsScreen(
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel
            )
        }

        composable(Routes.MY_CHILDREN) {
            val viewModel = viewModel<MyChildrenViewModel>(
                factory = MyChildrenViewModel.Factory(
                    ChildrenRepository(app.networkModule.childrenApi, app.tokenManager)
                )
            )
            MyChildrenScreen(
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onChildClick = { childId ->
                    navController.navigate(Routes.childHealthCard(childId))
                },
                onBack = { navController.popBackStack() },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }

        composable(
            route = Routes.CHILD_HEALTH_CARD,
            arguments = listOf(navArgument("childId") { type = NavType.IntType })
        ) { backStackEntry ->
            val childId = backStackEntry.arguments?.getInt("childId") ?: return@composable

            var isRchStaff by remember { mutableStateOf(false) }
            LaunchedEffect(Unit) {
                val role = app.tokenManager.getRole()
                isRchStaff = role == "rch"
            }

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
                isRchStaff = isRchStaff,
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
            AppointmentsScreen(
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel
            )
        }

        composable(Routes.NOTIFICATIONS) {
            val viewModel = viewModel<NotificationsViewModel>(
                factory = NotificationsViewModel.Factory(
                    NotificationsRepository(app.networkModule.notificationsApi, app.tokenManager)
                )
            )
            NotificationsScreen(
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel
            )
        }

        composable(Routes.ACCOUNT) {
            val viewModel = viewModel<AccountViewModel>(
                factory = AccountViewModel.Factory(
                    authRepository,
                    app.networkModule.profileApi
                )
            )
            AccountScreen(
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                onBack = { navController.popBackStack() },
                viewModel = viewModel,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            )
        }
    }
}
