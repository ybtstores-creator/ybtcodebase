package com.ybt.packerservice.presentation.navigation

import androidx.compose.animation.AnimatedContentTransitionScope
import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInHorizontally
import androidx.compose.animation.slideOutHorizontally
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Modifier
import androidx.navigation.NavGraph.Companion.findStartDestination
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.navArgument
import androidx.navigation.navDeepLink
import com.ybt.packerservice.data.local.prefs.SessionEvent
import com.ybt.packerservice.presentation.screens.categories.CategoriesScreen
import com.ybt.packerservice.presentation.screens.categories.CategoryPostsScreen
import com.ybt.packerservice.presentation.screens.editprofile.EditProfileScreen
import com.ybt.packerservice.presentation.screens.forgotpassword.ForgotPasswordScreen
import com.ybt.packerservice.presentation.screens.home.HomeScreen
import com.ybt.packerservice.presentation.screens.login.LoginScreen
import com.ybt.packerservice.presentation.screens.pages.PageDetailScreen
import com.ybt.packerservice.presentation.screens.pages.PagesScreen
import com.ybt.packerservice.presentation.screens.postdetail.PostDetailScreen
import com.ybt.packerservice.presentation.screens.profile.ProfileScreen
import com.ybt.packerservice.presentation.screens.register.RegisterScreen
import com.ybt.packerservice.presentation.screens.splash.SplashScreen
import com.ybt.packerservice.presentation.screens.welcome.WelcomeScreen
import kotlinx.coroutines.flow.SharedFlow

private const val ANIM_DURATION = 300
private const val TAB_ANIM_DURATION = 200

@Composable
fun YbtNavHost(
    navController: NavHostController,
    sessionEvents: SharedFlow<SessionEvent>,
    modifier: Modifier = Modifier,
    startDestination: String = Screen.Splash.route
) {
    // Global 401 handling: force navigation back to Welcome, clearing the back stack.
    LaunchedEffect(Unit) {
        sessionEvents.collect { event ->
            if (event is SessionEvent.ForceLogout) {
                navController.navigate(Screen.Welcome.route) {
                    popUpTo(navController.graph.findStartDestination().id) { inclusive = true }
                    launchSingleTop = true
                }
            }
        }
    }

    NavHost(
        navController = navController,
        startDestination = startDestination,
        modifier = modifier,
        enterTransition = { fadeIn(tween(ANIM_DURATION)) },
        exitTransition = { fadeOut(tween(ANIM_DURATION)) }
    ) {
        composable(Screen.Splash.route) {
            SplashScreen(
                onNavigateToWelcome = {
                    navController.navigate(Screen.Welcome.route) {
                        popUpTo(Screen.Splash.route) { inclusive = true }
                    }
                },
                onNavigateToHome = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Splash.route) { inclusive = true }
                    }
                }
            )
        }

        composable(
            Screen.Welcome.route,
            enterTransition = { fadeIn(tween(ANIM_DURATION)) },
            exitTransition = { fadeOut(tween(ANIM_DURATION)) }
        ) {
            WelcomeScreen(
                onLoginClick = { navController.navigate(Screen.Login.route) },
                onRegisterClick = { navController.navigate(Screen.Register.route) },
                onGuestClick = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Welcome.route) { inclusive = true }
                    }
                }
            )
        }

        composable(
            Screen.Login.route,
            enterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { it } },
            exitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { -it } },
            popEnterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { -it } },
            popExitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { it } }
        ) {
            LoginScreen(
                onBackClick = { navController.popBackStack() },
                onLoginSuccess = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Welcome.route) { inclusive = true }
                    }
                },
                onForgotPasswordClick = { navController.navigate(Screen.ForgotPassword.route) },
                onCreateAccountClick = {
                    navController.navigate(Screen.Register.route) {
                        popUpTo(Screen.Login.route) { inclusive = true }
                    }
                }
            )
        }

        composable(
            Screen.Register.route,
            enterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { it } },
            exitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { -it } },
            popEnterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { -it } },
            popExitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { it } }
        ) {
            RegisterScreen(
                onBackClick = { navController.popBackStack() },
                onRegisterSuccess = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Welcome.route) { inclusive = true }
                    }
                },
                onSignInClick = {
                    navController.navigate(Screen.Login.route) {
                        popUpTo(Screen.Register.route) { inclusive = true }
                    }
                }
            )
        }

        composable(Screen.ForgotPassword.route) {
            ForgotPasswordScreen(
                onBackClick = { navController.popBackStack() },
                onBackToLoginClick = {
                    navController.popBackStack(Screen.Login.route, inclusive = false)
                }
            )
        }

        composable(
            Screen.Home.route,
            enterTransition = { fadeIn(tween(TAB_ANIM_DURATION)) },
            exitTransition = { fadeOut(tween(TAB_ANIM_DURATION)) }
        ) {
            HomeScreen(
                onPostClick = { id -> navController.navigate(Screen.PostDetail.createRoute(id)) }
            )
        }

        composable(
            Screen.PostDetail.route,
            arguments = listOf(navArgument(Screen.ARG_ID) { type = NavType.LongType }),
            deepLinks = listOf(navDeepLink { uriPattern = "https://www.ybtpackingservice.com/post/{${Screen.ARG_ID}}" }),
            enterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { it } },
            exitTransition = { fadeOut(tween(ANIM_DURATION)) },
            popExitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { it } }
        ) {
            PostDetailScreen(onBackClick = { navController.popBackStack() })
        }

        composable(
            Screen.Categories.route,
            enterTransition = { fadeIn(tween(TAB_ANIM_DURATION)) },
            exitTransition = { fadeOut(tween(TAB_ANIM_DURATION)) }
        ) {
            CategoriesScreen(
                onCategoryClick = { id -> navController.navigate(Screen.CategoryPosts.createRoute(id)) }
            )
        }

        composable(
            Screen.CategoryPosts.route,
            arguments = listOf(navArgument(Screen.ARG_ID) { type = NavType.LongType }),
            enterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { it } },
            popExitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { it } }
        ) {
            CategoryPostsScreen(
                onBackClick = { navController.popBackStack() },
                onPostClick = { id -> navController.navigate(Screen.PostDetail.createRoute(id)) }
            )
        }

        composable(
            Screen.Profile.route,
            enterTransition = { fadeIn(tween(TAB_ANIM_DURATION)) },
            exitTransition = { fadeOut(tween(TAB_ANIM_DURATION)) }
        ) {
            ProfileScreen(
                onEditProfileClick = { navController.navigate(Screen.EditProfile.route) },
                onLoginClick = { navController.navigate(Screen.Login.route) },
                onRegisterClick = { navController.navigate(Screen.Register.route) },
                onLoggedOut = {
                    navController.navigate(Screen.Welcome.route) {
                        popUpTo(navController.graph.findStartDestination().id) { inclusive = true }
                    }
                }
            )
        }

        composable(
            Screen.EditProfile.route,
            enterTransition = { slideInHorizontally(tween(ANIM_DURATION)) { it } },
            popExitTransition = { slideOutHorizontally(tween(ANIM_DURATION)) { it } }
        ) {
            EditProfileScreen(
                onBackClick = { navController.popBackStack() },
                onSaveSuccess = { navController.popBackStack() }
            )
        }

        composable(Screen.Pages.route) {
            PagesScreen(
                onBackClick = { navController.popBackStack() },
                onPageClick = { id -> navController.navigate(Screen.PageDetail.createRoute(id)) }
            )
        }

        composable(
            Screen.PageDetail.route,
            arguments = listOf(navArgument(Screen.ARG_ID) { type = NavType.LongType }),
            deepLinks = listOf(navDeepLink { uriPattern = "https://www.ybtpackingservice.com/page/{${Screen.ARG_ID}}" })
        ) {
            PageDetailScreen(onBackClick = { navController.popBackStack() })
        }
    }
}
