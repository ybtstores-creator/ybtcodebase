package com.ybt.packerservice.presentation.screens.home

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.derivedStateOf
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.google.accompanist.swiperefresh.SwipeRefresh
import com.google.accompanist.swiperefresh.SwipeRefreshState
import com.google.accompanist.swiperefresh.rememberSwipeRefreshState
import com.ybt.packerservice.presentation.components.EmptyStateView
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.HomeFeedShimmerList
import com.ybt.packerservice.presentation.components.OfflineBanner
import com.ybt.packerservice.presentation.components.PostCard
import com.ybt.packerservice.presentation.components.YbtTopAppBar

/**
 * Home Feed — One UI cards, pull-to-refresh, auto-pagination near bottom,
 * shimmer skeletons on first load, empty/error states.
 */
@Composable
fun HomeScreen(
    onPostClick: (Long) -> Unit,
    viewModel: HomeViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    val isOnline by viewModel.isOnline.collectAsState()
    val listState = androidx.compose.foundation.lazy.rememberLazyListState()
    val swipeState = rememberSwipeRefreshState(isRefreshing = uiState.isRefreshing)

    val shouldLoadMore by remember {
        derivedStateOf {
            val layoutInfo = listState.layoutInfo
            val totalItems = layoutInfo.totalItemsCount
            val lastVisible = layoutInfo.visibleItemsInfo.lastOrNull()?.index ?: 0
            totalItems > 0 && lastVisible >= totalItems - 3
        }
    }

    LaunchedEffect(shouldLoadMore) {
        if (shouldLoadMore) viewModel.loadNextPage()
    }

    Scaffold(
        topBar = { YbtTopAppBar(title = "YBT Packing Service") }
    ) { padding ->
        Column(modifier = Modifier.padding(padding)) {
            if (!isOnline) {
                OfflineBanner()
            }

            when {
                uiState.isInitialLoading -> HomeFeedShimmerList()
                uiState.errorMessage != null && uiState.posts.isEmpty() -> ErrorStateView(
                    message = uiState.errorMessage ?: "Something went wrong",
                    onRetry = viewModel::loadInitial
                )
                uiState.posts.isEmpty() -> EmptyStateView(
                    message = "No posts yet",
                    onAction = viewModel::loadInitial
                )
                else -> SwipeRefresh(state = swipeState, onRefresh = viewModel::refresh) {
                    LazyColumn(
                        state = listState,
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = androidx.compose.foundation.layout.PaddingValues(16.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        items(uiState.posts, key = { it.id }) { post ->
                            PostCard(post = post, onClick = { onPostClick(post.id) })
                        }
                        if (uiState.isLoadingMore) {
                            item(key = "loading_more") {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(16.dp),
                                    contentAlignment = Alignment.Center
                                ) {
                                    CircularProgressIndicator(color = MaterialTheme.colorScheme.primary)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
