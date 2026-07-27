package com.ybt.packerservice.presentation.screens.welcome

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.ybt.packerservice.presentation.components.GoldOutlinedButton
import com.ybt.packerservice.presentation.components.GreenFilledButton
import com.ybt.packerservice.presentation.components.GreenTextButton
import com.ybt.packerservice.presentation.theme.YbtTheme

/** Guest landing screen: Login / Register / Continue as Guest. No bottom nav here. */
@Composable
fun WelcomeScreen(
    onLoginClick: () -> Unit,
    onRegisterClick: () -> Unit,
    onGuestClick: () -> Unit
) {
    Surface(modifier = Modifier.fillMaxSize(), color = MaterialTheme.colorScheme.background) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center
        ) {
            // Brand logo mark
            Box(
                modifier = Modifier
                    .size(96.dp)
                    .clip(CircleShape)
                    .background(MaterialTheme.colorScheme.primary),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    text = "YBT",
                    color = MaterialTheme.colorScheme.onPrimary,
                    fontWeight = FontWeight.Thin,
                    fontSize = 28.sp
                )
            }

            Spacer(Modifier.height(32.dp))

            Text(
                text = "Welcome to YBT Packing Service",
                style = MaterialTheme.typography.headlineSmall,
                textAlign = TextAlign.Center,
                fontWeight = FontWeight.Light
            )

            Spacer(Modifier.height(8.dp))

            Text(
                text = "Track your shipments with ease",
                style = MaterialTheme.typography.bodyLarge,
                color = YbtTheme.colors.textSecondary,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(48.dp))

            GreenFilledButton(text = "Login", onClick = onLoginClick)
            Spacer(Modifier.height(16.dp))
            GoldOutlinedButton(text = "Register", onClick = onRegisterClick)
            Spacer(Modifier.height(16.dp))
            GreenTextButton(text = "Continue as Guest", onClick = onGuestClick, modifier = Modifier.fillMaxWidth())

            Spacer(Modifier.height(24.dp))

            Text(
                text = "Guest users can browse posts and pages",
                style = MaterialTheme.typography.labelSmall,
                color = YbtTheme.colors.textSecondary,
                textAlign = TextAlign.Center
            )
        }
    }
}
