package com.ybt.packerservice.presentation.screens.pages

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.EmptyStateView
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.CardCornerRadius
import com.ybt.packerservice.presentation.theme.CardElevation

@Composable
fun PagesScreen(
    onBackClick: () -> Unit,
    onPageClick: (Long) -> Unit,
    viewModel: PagesViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    Scaffold(
        topBar = { YbtTopAppBar(title = "Pages", showBackButton = true, onBackClick = onBackClick) }
    ) { padding ->
        when {
            uiState.isLoading -> androidx.compose.foundation.layout.Box(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator(color = MaterialTheme.colorScheme.primary) }

            uiState.errorMessage != null && uiState.pages.isEmpty() -> ErrorStateView(
                message = uiState.errorMessage ?: "Something went wrong",
                onRetry = viewModel::load,
                modifier = Modifier.padding(padding)
            )

            uiState.pages.isEmpty() -> EmptyStateView(
                message = "No pages available",
                onAction = viewModel::load,
                modifier = Modifier.padding(padding)
            )

            else -> LazyColumn(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                items(uiState.pages, key = { it.id }) { page ->
                    Card(
                        onClick = { onPageClick(page.id) },
                        shape = androidx.compose.foundation.shape.RoundedCornerShape(CardCornerRadius),
                        elevation = CardDefaults.cardElevation(defaultElevation = CardElevation),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = page.title,
                            style = MaterialTheme.typography.titleMedium,
                            modifier = Modifier.padding(16.dp)
                        )
                    }
                }
            }
        }
    }
}
