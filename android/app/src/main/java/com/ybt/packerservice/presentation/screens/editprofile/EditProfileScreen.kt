package com.ybt.packerservice.presentation.screens.editprofile

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Description
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.GoldFilledButton
import com.ybt.packerservice.presentation.components.GreenTextButton
import com.ybt.packerservice.presentation.components.YbtTextField
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.YbtTheme
import com.ybt.packerservice.util.Constants

@Composable
fun EditProfileScreen(
    onBackClick: () -> Unit,
    onSaveSuccess: () -> Unit,
    viewModel: EditProfileViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    LaunchedEffect(uiState.saveSuccess) {
        if (uiState.saveSuccess) {
            viewModel.consumeSaveSuccess()
            onSaveSuccess()
        }
    }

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
                text = "Edit Profile",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Thin
            )
            Spacer(Modifier.height(24.dp))

            val initials = uiState.name.trim().split(" ")
                .mapNotNull { it.firstOrNull()?.uppercaseChar() }
                .take(2)
                .joinToString("")

            Box(
                modifier = Modifier
                    .size(88.dp)
                    .clip(CircleShape)
                    .background(MaterialTheme.colorScheme.primary),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    text = initials.ifBlank { "?" },
                    color = MaterialTheme.colorScheme.onPrimary,
                    fontSize = 32.sp,
                    fontWeight = FontWeight.Medium
                )
            }

            Spacer(Modifier.height(24.dp))

            YbtTextField(
                value = uiState.name,
                onValueChange = viewModel::onNameChange,
                label = "Display Name",
                leadingIcon = Icons.Filled.Person,
                enabled = !uiState.isLoading
            )
            Spacer(Modifier.height(16.dp))

            YbtTextField(
                value = uiState.description,
                onValueChange = viewModel::onDescriptionChange,
                label = "Bio / Description",
                leadingIcon = Icons.Filled.Description,
                enabled = !uiState.isLoading,
                singleLine = false,
                maxLines = 5
            )
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                Text(
                    text = "${uiState.description.length}/${Constants.BIO_MAX_LENGTH}",
                    style = MaterialTheme.typography.labelSmall,
                    color = YbtTheme.colors.textSecondary
                )
            }

            if (uiState.errorMessage != null) {
                Spacer(Modifier.height(8.dp))
                Text(
                    text = uiState.errorMessage.orEmpty(),
                    color = MaterialTheme.colorScheme.error,
                    style = MaterialTheme.typography.bodySmall
                )
            }

            Spacer(Modifier.height(24.dp))
            GoldFilledButton(
                text = "Save",
                onClick = viewModel::save,
                loading = uiState.isLoading,
                enabled = uiState.name.trim().length >= 2
            )
            Spacer(Modifier.height(12.dp))
            GreenTextButton(text = "Cancel", onClick = onBackClick)
        }
    }
}
