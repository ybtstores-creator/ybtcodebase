package com.ybt.packerservice.presentation.navigation

sealed class Screen(val route: String) {
    data object Splash : Screen("splash")
    data object Welcome : Screen("welcome")
    data object Login : Screen("login")
    data object Register : Screen("register")
    data object ForgotPassword : Screen("forgot_password")
    data object Home : Screen("home")
    data object PostDetail : Screen("post/{id}") {
        fun createRoute(id: Long) = "post/$id"
    }
    data object Categories : Screen("categories")
    data object CategoryPosts : Screen("category/{id}") {
        fun createRoute(id: Long) = "category/$id"
    }
    data object Profile : Screen("profile")
    data object EditProfile : Screen("edit_profile")
    data object Pages : Screen("pages")
    data object PageDetail : Screen("page/{id}") {
        fun createRoute(id: Long) = "page/$id"
    }

    companion object {
        const val ARG_ID = "id"
    }
}

/** Routes that show the One UI bottom navigation bar. */
val BOTTOM_NAV_ROUTES = setOf(Screen.Home.route, Screen.Categories.route, Screen.Profile.route)
