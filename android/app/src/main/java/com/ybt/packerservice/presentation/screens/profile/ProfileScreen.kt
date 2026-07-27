package com.ybt.packerservice.presentation.screens.profile

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.IntrinsicSize
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import coil.compose.AsyncImage
import com.ybt.packerservice.presentation.components.GoldFilledButton
import com.ybt.packerservice.presentation.components.GoldOutlinedButton
import com.ybt.packerservice.presentation.components.GreenFilledButton
import com.ybt.packerservice.presentation.components.RedOutlinedButton
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.CardCornerRadius
import com.ybt.packerservice.presentation.theme.CardElevation
import com.ybt.packerservice.presentation.theme.GoldAccentStripWidth
import com.ybt.packerservice.presentation.theme.YbtTheme

@Composable
fun ProfileScreen(
    onEditProfileClick: () -> Unit,
    onLoginClick: () -> Unit,
    onRegisterClick: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: ProfileViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    LaunchedEffect(uiState.loggedOut) {
        if (uiState.loggedOut) {
            viewModel.consumeLoggedOut()
            onLoggedOut()
        }
    }

    if (uiState.showLogoutConfirm) {
        AlertDialog(
            onDismissRequest = viewModel::dismissLogoutConfirm,
            title = { Text("Log out?") },
            text = { Text("You'll need to sign in again to access your profile.") },
            confirmButton = {
                TextButton(onClick = viewModel::confirmLogout) {
                    Text("Logout", color = MaterialTheme.colorScheme.error)
                }
            },
            dismissButton = {
                TextButton(onClick = viewModel::dismissLogoutConfirm) { Text("Cancel") }
            }
        )
    }

    Scaffold(
        topBar = { YbtTopAppBar(title = "My Profile") }
    ) { padding ->
        if (!uiState.isLoggedIn) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .padding(24.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.Center
            ) {
                Text(
                    text = "Sign in to view your profile",
                    style = MaterialTheme.typography.titleMedium,
                    textAlign = androidx.compose.ui.text.style.TextAlign.Center
                )
                Spacer(Modifier.height(24.dp))
                GreenFilledButton(text = "Login", onClick = onLoginClick)
                Spacer(Modifier.height(12.dp))
                GoldOutlinedButton(text = "Register", onClick = onRegisterClick)
            }
            return@Scaffold
        }

        if (uiState.isLoading && uiState.profile == null) {
            Box(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentAlignment = Alignment.Center
            ) {
                CircularProgressIndicator(color = MaterialTheme.colorScheme.primary)
            }
            return@Scaffold
        }

        val profile = uiState.profile

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(20.dp)
        ) {
            Column(
                modifier = Modifier.fillMaxWidth(),
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                AsyncImage(
                    model = profile?.avatarUrl,
                    contentDescription = "Profile avatar",
                    contentScale = androidx.compose.ui.layout.ContentScale.Crop,
                    modifier = Modifier
                        .size(80.dp)
                        .clip(CircleShape)
                        .border(2.dp, YbtTheme.colors.gold, CircleShape)
                )
                Spacer(Modifier.height(12.dp))
                Text(
                    text = profile?.displayName.orEmpty(),
                    fontWeight = FontWeight.Medium,
                    fontSize = 20.sp
                )
                Text(
                    text = "@${profile?.username.orEmpty()}",
                    color = Color.Gray,
                    style = MaterialTheme.typography.bodyMedium
                )
            }

            Spacer(Modifier.height(24.dp))

            Card(
                shape = RoundedCornerShape(CardCornerRadius),
                elevation = CardDefaults.cardElevation(defaultElevation = CardElevation),
                colors = CardDefaults.cardColors(containerColor = YbtTheme.colors.cardSurface)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(IntrinsicSize.Min)
                ) {
                    Box(
                        modifier = Modifier
                            .width(GoldAccentStripWidth)
                            .fillMaxHeight()
                            .background(MaterialTheme.colorScheme.primary)
                    )
                    Column(modifier = Modifier.padding(16.dp)) {
                        ProfileInfoRow(icon = Icons.Filled.Lock, label = "Email", value = profile?.email.orEmpty())
                        androidx.compose.material3.Divider(color = YbtTheme.colors.divider, modifier = Modifier.padding(vertical = 12.dp))
                        ProfileInfoRow(icon = Icons.Filled.Person, label = "Username", value = profile?.username.orEmpty())
                        androidx.compose.material3.Divider(color = YbtTheme.colors.divider, modifier = Modifier.padding(vertical = 12.dp))
                        ProfileInfoRow(
                            icon = Icons.Filled.Edit,
                            label = "Bio",
                            value = profile?.description?.ifBlank { "No bio yet" } ?: "No bio yet"
                        )
                    }
                }
            }

            Spacer(Modifier.height(24.dp))
            GoldFilledButton(text = "Edit Profile", onClick = onEditProfileClick)
            Spacer(Modifier.height(12.dp))
            RedOutlinedButton(text = "Logout", onClick = viewModel::requestLogoutConfirm)
        }
    }
}

@Composable
private fun ProfileInfoRow(icon: androidx.compose.ui.graphics.vector.ImageVector, label: String, value: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Icon(icon, contentDescription = label, tint = MaterialTheme.colorScheme.primary)
        Spacer(Modifier.width(12.dp))
        Column {
            Text(label, style = MaterialTheme.typography.labelSmall, color = Color.Gray)
            Text(value, style = MaterialTheme.typography.bodyMedium)
        }
    }
}
