package com.ybt.packerservice.presentation.screens.forgotpassword

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.GreenFilledButton
import com.ybt.packerservice.presentation.components.GreenTextButton
import com.ybt.packerservice.presentation.components.YbtTextField
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.YbtTheme

@Composable
fun ForgotPasswordScreen(
    onBackClick: () -> Unit,
    onBackToLoginClick: () -> Unit,
    viewModel: ForgotPasswordViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    Scaffold(
        topBar = { YbtTopAppBar(title = "", showBackButton = true, onBackClick = onBackClick) }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(horizontal = 24.dp, vertical = 16.dp)
        ) {
            Text(
                text = "Reset Password",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Thin
            )
            Spacer(Modifier.height(12.dp))

            if (uiState.success) {
                Column(
                    modifier = Modifier.fillMaxSize(),
                    horizontalAlignment = Alignment.CenterHorizontally,
                    verticalArrangement = Arrangement.Center
                ) {
                    Icon(
                        imageVector = Icons.Filled.CheckCircle,
                        contentDescription = "Success",
                        tint = MaterialTheme.colorScheme.primary,
                        modifier = Modifier.height(64.dp)
                    )
                    Spacer(Modifier.height(16.dp))
                    Text(
                        text = "Check your email",
                        style = MaterialTheme.typography.titleMedium,
                        textAlign = TextAlign.Center
                    )
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = "We've sent a password reset link if an account matches that username or email.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = YbtTheme.colors.textSecondary,
                        textAlign = TextAlign.Center
                    )
                    Spacer(Modifier.height(24.dp))
                    GreenTextButton(text = "Back to Login", onClick = onBackToLoginClick)
                }
            } else {
                Text(
                    text = "Enter your username or email to receive a reset link",
                    style = MaterialTheme.typography.bodyMedium,
                    color = YbtTheme.colors.textSecondary
                )
                Spacer(Modifier.height(24.dp))
                YbtTextField(
                    value = uiState.userLogin,
                    onValueChange = viewModel::onUserLoginChange,
                    label = "Username or Email",
                    leadingIcon = Icons.Filled.Person,
                    enabled = !uiState.isLoading
                )

                if (uiState.errorMessage != null) {
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = uiState.errorMessage.orEmpty(),
                        color = MaterialTheme.colorScheme.error,
                        style = MaterialTheme.typography.bodySmall
                    )
                }

                Spacer(Modifier.height(24.dp))
                GreenFilledButton(
                    text = "Send Reset Link",
                    onClick = viewModel::sendResetLink,
                    loading = uiState.isLoading,
                    enabled = uiState.userLogin.isNotBlank()
                )
                Spacer(Modifier.height(12.dp))
                GreenTextButton(text = "Back to Login", onClick = onBackToLoginClick)
            }
        }
    }
}
