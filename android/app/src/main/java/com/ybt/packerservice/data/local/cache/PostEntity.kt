package com.ybt.packerservice.data.local.cache

import androidx.room.Entity
import androidx.room.PrimaryKey

/**
 * Offline cache for PUBLIC posts only (no auth data ever stored here).
 * Used to render the Home feed instantly on cold start / while offline.
 */
@Entity(tableName = "cached_posts")
data class PostEntity(
    @PrimaryKey val id: Long,
    val title: String,
    val excerpt: String,
    val contentHtml: String,
    val date: String,
    val link: String,
    val featuredImageUrl: String?,
    val authorId: Long,
    val authorName: String,
    val authorAvatarUrl: String?,
    val categoryIdsCsv: String,
    val categoryNamesCsv: String,
    val page: Int,
    val cachedAtEpochMs: Long
)
