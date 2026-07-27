package com.ybt.packerservice.presentation.screens.postdetail

import android.webkit.WebView
import androidx.compose.foundation.background
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.weight
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.Send
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Divider
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.hilt.navigation.compose.hiltViewModel
import coil.compose.AsyncImage
import com.ybt.packerservice.presentation.components.CategoryChip
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.HomeFeedShimmerList
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.theme.YbtTheme

@Composable
fun PostDetailScreen(
    onBackClick: () -> Unit,
    viewModel: PostDetailViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    val isDarkTheme = isSystemInDarkTheme()

    Scaffold(
        topBar = { YbtTopAppBar(title = "", showBackButton = true, onBackClick = onBackClick) },
        bottomBar = {
            if (uiState.isLoggedIn && uiState.post != null) {
                CommentInputBar(
                    value = uiState.commentDraft,
                    onValueChange = viewModel::onCommentDraftChange
                )
            }
        }
    ) { padding ->
        when {
            uiState.isLoading -> HomeFeedShimmerList(modifier = Modifier.padding(padding), count = 1)
            uiState.errorMessage != null && uiState.post == null -> ErrorStateView(
                message = uiState.errorMessage ?: "Something went wrong",
                onRetry = viewModel::loadPost,
                modifier = Modifier.padding(padding)
            )
            uiState.post != null -> {
                val post = uiState.post!!
                Column(
                    modifier = Modifier
                        .padding(padding)
                        .fillMaxSize()
                        .verticalScroll(rememberScrollState())
                ) {
                    if (!post.featuredImageUrl.isNullOrBlank()) {
                        AsyncImage(
                            model = post.featuredImageUrl,
                            contentDescription = "Featured image for ${post.title}",
                            contentScale = ContentScale.Crop,
                            modifier = Modifier
                                .fillMaxWidth()
                                .aspectRatio(16f / 9f)
                        )
                    }

                    Column(modifier = Modifier.padding(20.dp)) {
                        Text(
                            text = post.title,
                            fontWeight = FontWeight.Thin,
                            fontSize = 28.sp,
                            style = MaterialTheme.typography.headlineMedium
                        )
                        Spacer(Modifier.height(16.dp))

                        Row(verticalAlignment = Alignment.CenterVertically) {
                            AsyncImage(
                                model = post.authorAvatarUrl,
                                contentDescription = "${post.authorName} avatar",
                                contentScale = ContentScale.Crop,
                                modifier = Modifier
                                    .size(40.dp)
                                    .clip(CircleShape)
                            )
                            Spacer(Modifier.width(12.dp))
                            Column {
                                Text(post.authorName, fontWeight = FontWeight.Medium, style = MaterialTheme.typography.bodyMedium)
                                Text(post.dateDisplay, color = Color.Gray, style = MaterialTheme.typography.bodySmall)
                            }
                        }

                        if (post.categories.isNotEmpty()) {
                            Spacer(Modifier.height(12.dp))
                            LazyRow {
                                items(post.categories, key = { it.id }) { category ->
                                    Box(modifier = Modifier.padding(end = 8.dp)) {
                                        CategoryChip(name = category.name)
                                    }
                                }
                            }
                        }

                        Spacer(Modifier.height(16.dp))

                        AndroidView(
                            modifier = Modifier.fillMaxWidth(),
                            factory = { context ->
                                WebView(context).apply {
                                    settings.javaScriptEnabled = true
                                    setBackgroundColor(if (isDarkTheme) 0xFF121212.toInt() else 0xFFFFFFFF.toInt())
                                }
                            },
                            update = { webView ->
                                val html = PostContentHtmlBuilder.build(post.contentHtml, isDarkTheme)
                                webView.loadDataWithBaseURL(null, html, "text/html", "UTF-8", null)
                            }
                        )

                        Spacer(Modifier.height(24.dp))
                        Divider()
                        Spacer(Modifier.height(16.dp))

                        Text(
                            text = "Comments (${uiState.comments.size})",
                            style = MaterialTheme.typography.titleMedium
                        )
                        Spacer(Modifier.height(12.dp))

                        if (uiState.isCommentsLoading) {
                            CircularProgressIndicator(
                                color = MaterialTheme.colorScheme.primary,
                                modifier = Modifier.size(24.dp)
                            )
                        } else if (uiState.comments.isEmpty()) {
                            Text(
                                text = "No comments yet.",
                                color = YbtTheme.colors.textSecondary,
                                style = MaterialTheme.typography.bodyMedium
                            )
                        } else {
                            uiState.comments.forEachIndexed { index, comment ->
                                Row(modifier = Modifier.padding(vertical = 12.dp)) {
                                    AsyncImage(
                                        model = comment.authorAvatarUrl,
                                        contentDescription = "${comment.authorName} avatar",
                                        contentScale = ContentScale.Crop,
                                        modifier = Modifier
                                            .size(32.dp)
                                            .clip(CircleShape)
                                    )
                                    Spacer(Modifier.width(12.dp))
                                    Column {
                                        Row(verticalAlignment = Alignment.CenterVertically) {
                                            Text(comment.authorName, fontWeight = FontWeight.Medium, style = MaterialTheme.typography.bodySmall)
                                            Spacer(Modifier.width(8.dp))
                                            Text(comment.dateDisplay, color = Color.Gray, style = MaterialTheme.typography.labelSmall)
                                        }
                                        Spacer(Modifier.height(4.dp))
                                        Text(
                                            text = android.text.Html.fromHtml(
                                                comment.contentHtml,
                                                android.text.Html.FROM_HTML_MODE_COMPACT
                                            ).toString(),
                                            style = MaterialTheme.typography.bodyMedium
                                        )
                                    }
                                }
                                if (index != uiState.comments.lastIndex) {
                                    Divider(color = YbtTheme.colors.divider)
                                }
                            }
                        }
                        Spacer(Modifier.height(24.dp))
                    }
                }
            }
        }
    }
}

@Composable
private fun CommentInputBar(value: String, onValueChange: (String) -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(12.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        OutlinedTextField(
            value = value,
            onValueChange = onValueChange,
            placeholder = { Text("Add a comment...") },
            modifier = Modifier.weight(1f),
            singleLine = true
        )
        Spacer(Modifier.width(8.dp))
        IconButton(onClick = { /* Comment submission API not wired per allowed endpoint scope */ }) {
            androidx.compose.material3.Icon(
                imageVector = Icons.AutoMirrored.Filled.Send,
                contentDescription = "Send comment",
                tint = MaterialTheme.colorScheme.primary
            )
        }
    }
}
