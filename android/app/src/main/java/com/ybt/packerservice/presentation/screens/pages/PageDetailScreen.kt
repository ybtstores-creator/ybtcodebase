package com.ybt.packerservice.presentation.screens.pages

import android.webkit.WebView
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.hilt.navigation.compose.hiltViewModel
import coil.compose.AsyncImage
import com.ybt.packerservice.presentation.components.ErrorStateView
import com.ybt.packerservice.presentation.components.YbtTopAppBar
import com.ybt.packerservice.presentation.screens.postdetail.PostContentHtmlBuilder

@Composable
fun PageDetailScreen(
    onBackClick: () -> Unit,
    viewModel: PageDetailViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    val isDarkTheme = isSystemInDarkTheme()

    Scaffold(
        topBar = { YbtTopAppBar(title = "", showBackButton = true, onBackClick = onBackClick) }
    ) { padding ->
        when {
            uiState.isLoading -> androidx.compose.foundation.layout.Box(
                modifier = Modifier.fillMaxSize().padding(padding),
                contentAlignment = Alignment.Center
            ) { CircularProgressIndicator(color = MaterialTheme.colorScheme.primary) }

            uiState.errorMessage != null && uiState.page == null -> ErrorStateView(
                message = uiState.errorMessage ?: "Something went wrong",
                onRetry = viewModel::load,
                modifier = Modifier.padding(padding)
            )

            uiState.page != null -> {
                val page = uiState.page!!
                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .verticalScroll(rememberScrollState())
                ) {
                    if (!page.featuredImageUrl.isNullOrBlank()) {
                        AsyncImage(
                            model = page.featuredImageUrl,
                            contentDescription = "Featured image for ${page.title}",
                            contentScale = ContentScale.Crop,
                            modifier = Modifier.fillMaxWidth().aspectRatio(16f / 9f)
                        )
                    }
                    Column(modifier = Modifier.padding(20.dp)) {
                        Text(
                            text = page.title,
                            fontWeight = FontWeight.Thin,
                            style = MaterialTheme.typography.headlineMedium
                        )
                        androidx.compose.foundation.layout.Spacer(Modifier.padding(top = 16.dp))
                        AndroidView(
                            modifier = Modifier.fillMaxWidth(),
                            factory = { context ->
                                WebView(context).apply {
                                    settings.javaScriptEnabled = true
                                    setBackgroundColor(if (isDarkTheme) 0xFF121212.toInt() else 0xFFFFFFFF.toInt())
                                }
                            },
                            update = { webView ->
                                val html = PostContentHtmlBuilder.build(page.contentHtml, isDarkTheme)
                                webView.loadDataWithBaseURL(null, html, "text/html", "UTF-8", null)
                            }
                        )
                    }
                }
            }
        }
    }
}
