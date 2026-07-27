package com.ybt.packerservice

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import com.ybt.packerservice.data.local.prefs.SessionEvent
import com.ybt.packerservice.presentation.components.BottomNavTab
import com.ybt.packerservice.presentation.components.YbtBottomNavigationBar
import com.ybt.packerservice.presentation.navigation.BOTTOM_NAV_ROUTES
import com.ybt.packerservice.presentation.navigation.Screen
import com.ybt.packerservice.presentation.navigation.YbtNavHost
import com.ybt.packerservice.presentation.theme.ThemeMode
import com.ybt.packerservice.presentation.theme.YbtPackingServiceTheme
import dagger.hilt.android.AndroidEntryPoint
import kotlinx.coroutines.flow.SharedFlow

@AndroidEntryPoint
class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        setContent {
            val mainViewModel: MainViewModel = hiltViewModel()
            val themeMode by mainViewModel.themeMode.collectAsState()

            YbtPackingServiceTheme(themeMode = themeMode) {
                YbtApp(sessionEvents = mainViewModel.sessionEvents)
            }
        }
    }
}

@Composable
private fun YbtApp(sessionEvents: SharedFlow<SessionEvent>) {
    val navController: NavHostController = rememberNavController()
    val backStackEntry by navController.currentBackStackEntryAsState()
    val currentRoute = backStackEntry?.destination?.route

    Scaffold(
        bottomBar = {
            if (currentRoute in BOTTOM_NAV_ROUTES) {
                YbtBottomNavigationBar(
                    currentRoute = currentRoute,
                    onTabSelected = { tab ->
                        if (currentRoute != tab.route) {
                            navController.navigate(tab.route) {
                                popUpTo(Screen.Home.route) { saveState = true }
                                launchSingleTop = true
                                restoreState = true
                            }
                        }
                    }
                )
            }
        }
    ) { padding ->
        YbtNavHost(
            navController = navController,
            sessionEvents = sessionEvents,
            modifier = Modifier.padding(padding)
        )
    }
}
