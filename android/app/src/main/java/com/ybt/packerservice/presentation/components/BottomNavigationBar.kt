package com.ybt.packerservice.presentation.components

import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Category
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import com.ybt.packerservice.presentation.navigation.Screen
import com.ybt.packerservice.presentation.theme.YbtTheme

enum class BottomNavTab(val route: String, val label: String) {
    HOME(Screen.Home.route, "Home"),
    CATEGORIES(Screen.Categories.route, "Categories"),
    PROFILE(Screen.Profile.route, "Profile")
}

/** One UI style bottom navigation: Home & Profile active = green, Categories active = gold. */
@Composable
fun YbtBottomNavigationBar(
    currentRoute: String?,
    onTabSelected: (BottomNavTab) -> Unit
) {
    NavigationBar(containerColor = MaterialTheme.colorScheme.surface) {
        BottomNavTab.entries.forEach { tab ->
            val selected = currentRoute == tab.route
            val activeColor = if (tab == BottomNavTab.CATEGORIES) YbtTheme.colors.gold else MaterialTheme.colorScheme.primary
            NavigationBarItem(
                selected = selected,
                onClick = { onTabSelected(tab) },
                icon = {
                    Icon(
                        imageVector = when (tab) {
                            BottomNavTab.HOME -> Icons.Filled.Home
                            BottomNavTab.CATEGORIES -> Icons.Filled.Category
                            BottomNavTab.PROFILE -> Icons.Filled.Person
                        },
                        contentDescription = tab.label
                    )
                },
                label = { Text(tab.label) },
                colors = NavigationBarItemDefaults.colors(
                    selectedIconColor = activeColor,
                    selectedTextColor = activeColor,
                    indicatorColor = activeColor.copy(alpha = 0.15f)
                )
            )
        }
    }
}
