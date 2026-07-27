package com.ybt.packerservice.domain.model

/** Clean domain representation of a WordPress post — decoupled from DTO/network shape. */
data class Post(
    val id: Long,
    val title: String,
    val excerpt: String,
    val contentHtml: String,
    val dateDisplay: String,
    val link: String,
    val featuredImageUrl: String?,
    val authorId: Long,
    val authorName: String,
    val authorAvatarUrl: String?,
    val categories: List<Category>
)

data class PageContent(
    val id: Long,
    val title: String,
    val contentHtml: String,
    val dateDisplay: String,
    val link: String,
    val featuredImageUrl: String?
)

data class Category(
    val id: Long,
    val name: String,
    val slug: String,
    val description: String,
    val postCount: Int
)

data class Comment(
    val id: Long,
    val postId: Long,
    val authorName: String,
    val authorAvatarUrl: String?,
    val dateDisplay: String,
    val contentHtml: String
)

/**
 * Current authenticated user profile. Intentionally excludes roles/capabilities —
 * this app never exposes or requests admin-level fields.
 */
data class UserProfile(
    val id: Long,
    val displayName: String,
    val username: String,
    val email: String,
    val description: String,
    val avatarUrl: String?
)
