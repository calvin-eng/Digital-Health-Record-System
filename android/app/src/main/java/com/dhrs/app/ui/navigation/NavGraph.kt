package com.dhrs.app.ui.navigation

import androidx.compose.runtime.Composable
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import com.dhrs.app.DHRSApplication
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.ChildrenRepository
import com.dhrs.app.repository.MaternalRecordsRepository
import com.dhrs.app.repository.NotificationsRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.ui.screens.AppointmentsScreen
import com.dhrs.app.ui.screens.HealthRecordsScreen
import com.dhrs.app.ui.screens.HomeScreen
import com.dhrs.app.ui.screens.LoginScreen
import com.dhrs.app.ui.screens.MyChildrenScreen
import com.dhrs.app.ui.screens.NotificationsScreen
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel
import com.dhrs.app.ui.viewmodel.HomeViewModel
import com.dhrs.app.ui.viewmodel.LoginViewModel
import com.dhrs.app.ui.viewmodel.MyChildrenViewModel
import com.dhrs.app.ui.viewmodel.NotificationsViewModel

object Routes {
    const val LOGIN = "login"
    const val HOME = "home"
    const val HEALTH_RECORDS = "health_records"
    const val MY_CHILDREN = "my_children"
    const val APPOINTMENTS = "appointments"
    const val NOTIFICATIONS = "notifications"
}

@Composable
fun NavGraph(navController: NavHostController, app: DHRSApplication) {
    val authRepository = AuthRepository(app.networkModule.authApi, app.tokenManager)

    NavHost(navController = navController, startDestination = Routes.LOGIN) {
        composable(Routes.LOGIN) {
            val viewModel = viewModel<LoginViewModel>(
                factory = LoginViewModel.Factory(authRepository)
            )
            LoginScreen(
                onLoginSuccess = {
                    navController.navigate(Routes.HOME) {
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
                onLoggedOut = {
                    navController.navigate(Routes.LOGIN) {
                        popUpTo(0) { inclusive = true }
                    }
                },
                viewModel = viewModel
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
                viewModel = viewModel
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
    }
}
