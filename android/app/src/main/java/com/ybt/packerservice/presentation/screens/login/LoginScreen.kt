package com.ybt.packerservice.presentation.screens.login

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.weight
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.Divider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.GoldOutlinedButton
import com.ybt.packerservice.presentation.components.GreenFilledButton
import com.ybt.packerservice.presentation.components.GreenTextButton
import com.ybt.packerservice.presentation.components.YbtPasswordField
import com.ybt.packerservice.presentation.components.YbtTextField
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.YbtTheme

@Composable
fun LoginScreen(
    onBackClick: () -> Unit,
    onLoginSuccess: () -> Unit,
    onForgotPasswordClick: () -> Unit,
    onCreateAccountClick: () -> Unit,
    viewModel: LoginViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    LaunchedEffect(uiState.loginSuccess) {
        if (uiState.loginSuccess) {
            viewModel.consumeLoginSuccess()
            onLoginSuccess()
        }
    }

    Scaffold(
        topBar = {
            YbtTopAppBar(title = "", showBackButton = true, onBackClick = onBackClick)
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 24.dp, vertical = 16.dp)
        ) {
            Text(
                text = "Sign In",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Thin
            )
            Spacer(Modifier.height(24.dp))

            YbtTextField(
                value = uiState.username,
                onValueChange = viewModel::onUsernameChange,
                label = "Username or Email",
                leadingIcon = Icons.Filled.Person,
                keyboardType = KeyboardType.Email,
                enabled = !uiState.isLoading
            )
            Spacer(Modifier.height(16.dp))
            YbtPasswordField(
                value = uiState.password,
                onValueChange = viewModel::onPasswordChange,
                label = "Password",
                leadingIcon = Icons.Filled.Lock,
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
                text = "Login",
                onClick = viewModel::login,
                loading = uiState.isLoading,
                enabled = uiState.username.isNotBlank() && uiState.password.isNotBlank()
            )

            Spacer(Modifier.height(12.dp))
            androidx.compose.material3.TextButton(
                onClick = onForgotPasswordClick,
                modifier = Modifier.fillMaxWidth()
            ) {
                Text(
                    text = "Forgot Password?",
                    color = YbtTheme.colors.gold,
                    style = MaterialTheme.typography.titleSmall
                )
            }

            Spacer(Modifier.height(16.dp))
            Row(verticalAlignment = Alignment.CenterVertically) {
                Divider(modifier = Modifier.weight(1f))
                Text(
                    text = "  OR  ",
                    style = MaterialTheme.typography.labelMedium,
                    color = YbtTheme.colors.textSecondary
                )
                Divider(modifier = Modifier.weight(1f))
            }
            Spacer(Modifier.height(16.dp))

            GoldOutlinedButton(text = "Create Account", onClick = onCreateAccountClick)
            Spacer(Modifier.height(24.dp))
        }
    }
}
