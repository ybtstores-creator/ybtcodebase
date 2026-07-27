package com.ybt.packerservice.presentation.screens.categories

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ybt.packerservice.presentation.components.EmptyStateView
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.HomeFeedShimmerList
import com.ybt.packerservice.presentation.components.PostCard
import com.ybt.packerservice.presentation.components.YbtTopAppBar

@Composable
fun CategoryPostsScreen(
    onBackClick: () -> Unit,
    onPostClick: (Long) -> Unit,
    viewModel: CategoryPostsViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()

    Scaffold(
        topBar = { YbtTopAppBar(title = "Category Posts", showBackButton = true, onBackClick = onBackClick) }
    ) { padding ->
        when {
            uiState.isLoading -> HomeFeedShimmerList(modifier = Modifier.padding(padding))
            uiState.errorMessage != null && uiState.posts.isEmpty() -> ErrorStateView(
                message = uiState.errorMessage ?: "Something went wrong",
                onRetry = viewModel::load,
                modifier = Modifier.padding(padding)
            )
            uiState.posts.isEmpty() -> EmptyStateView(
                message = "No posts in this category yet",
                onAction = viewModel::load,
                modifier = Modifier.padding(padding)
            )
            else -> LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding),
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                items(uiState.posts, key = { it.id }) { post ->
                    PostCard(post = post, onClick = { onPostClick(post.id) })
                }
            }
        }
    }
}
