package com.ybt.packerservice.presentation.screens.categories

import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.staggeredgrid.LazyVerticalStaggeredGrid
import androidx.compose.foundation.lazy.staggeredgrid.StaggeredGridCells
import androidx.compose.foundation.lazy.staggeredgrid.items
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.CategoryCard
import com.ybt.packerservice.presentation.components.EmptyStateView
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.YbtTopAppBar

@Composable
fun CategoriesScreen(
    onCategoryClick: (Long) -> Unit,
    viewModel: CategoriesViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    Scaffold(
        topBar = { YbtTopAppBar(title = "Categories") }
    ) { padding ->
        when {
            uiState.isLoading -> {
                // Reuse shimmer-style loading is optional here; simple centered spinner acceptable
                androidx.compose.foundation.layout.Box(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    contentAlignment = androidx.compose.ui.Alignment.Center
                ) {
                    androidx.compose.material3.CircularProgressIndicator(color = MaterialTheme.colorScheme.primary)
                }
            }
            uiState.errorMessage != null && uiState.categories.isEmpty() -> ErrorStateView(
                message = uiState.errorMessage ?: "Something went wrong",
                onRetry = viewModel::load,
                modifier = Modifier.padding(padding)
            )
            uiState.categories.isEmpty() -> EmptyStateView(
                message = "No categories yet",
                onAction = viewModel::load,
                modifier = Modifier.padding(padding)
            )
            else -> LazyVerticalStaggeredGrid(
                columns = StaggeredGridCells.Fixed(2),
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalItemSpacing = 12.dp,
                horizontalArrangement = androidx.compose.foundation.layout.Arrangement.spacedBy(12.dp)
            ) {
                items(uiState.categories, key = { it.id }) { category ->
                    CategoryCard(category = category, onClick = { onCategoryClick(category.id) })
                }
            }
        }
    }
}
