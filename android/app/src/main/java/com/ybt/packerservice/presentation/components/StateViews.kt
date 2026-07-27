package com.ybt.packerservice.presentation.components

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ErrorOutline
import androidx.compose.material.icons.filled.Inbox
import androidx.compose.material.icons.filled.WifiOff
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp

@Composable
fun EmptyStateView(
    message: String = "No posts yet",
    actionLabel: String = "Refresh",
    onAction: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .fillMaxSize()
            .padding(32.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center
    ) {
        Icon(
            imageVector = Icons.Filled.Inbox,
            contentDescription = null,
            tint = Color.Gray,
            modifier = Modifier.padding(bottom = 16.dp)
        )
        Text(text = message, style = MaterialTheme.typography.titleMedium, textAlign = TextAlign.Center)
        androidx.compose.foundation.layout.Spacer(Modifier.padding(top = 16.dp))
        GreenTextButton(text = actionLabel, onClick = onAction)
    }
}

@Composable
fun ErrorStateView(
    message: String = "Something went wrong",
    onRetry: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .fillMaxSize()
            .padding(32.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.Center
    ) {
        Icon(
            imageVector = Icons.Filled.ErrorOutline,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.error,
            modifier = Modifier.padding(bottom = 16.dp)
        )
        Text(text = message, style = MaterialTheme.typography.titleMedium, textAlign = TextAlign.Center)
        androidx.compose.foundation.layout.Spacer(Modifier.padding(top = 16.dp))
        GreenTextButton(text = "Retry", onClick = onRetry)
    }
}

/** Thin offline indicator banner shown at the top of list screens when there's no connectivity. */
@Composable
fun OfflineBanner(modifier: Modifier = Modifier) {
    Row(
        modifier = modifier
            .fillMaxWidth()
            .background(MaterialTheme.colorScheme.error)
            .padding(vertical = 6.dp),
        horizontalArrangement = Arrangement.Center,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(
            imageVector = Icons.Filled.WifiOff,
            contentDescription = "Offline",
            tint = MaterialTheme.colorScheme.onError,
            modifier = Modifier.padding(end = 8.dp)
        )
        Text(
            text = "You're offline — showing cached content",
            color = MaterialTheme.colorScheme.onError,
            style = MaterialTheme.typography.labelMedium
        )
    }
}
