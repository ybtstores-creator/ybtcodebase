package com.ybt.packerservice.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

/** WordPress "Rendered" field wrapper — used for title, content, excerpt. */
@JsonClass(generateAdapter = true)
data class RenderedFieldDto(
    @Json(name = "rendered") val rendered: String,
    @Json(name = "protected") val protectedContent: Boolean? = false
)

@JsonClass(generateAdapter = true)
data class WpEmbeddedDto(
    @Json(name = "author") val author: List<WpAuthorDto>? = null,
    @Json(name = "wp:featuredmedia") val featuredMedia: List<WpMediaDto>? = null,
    @Json(name = "wp:term") val terms: List<List<WpTermDto>>? = null
)

@JsonClass(generateAdapter = true)
data class WpPostDto(
    @Json(name = "id") val id: Long,
    @Json(name = "date") val date: String?,
    @Json(name = "date_gmt") val dateGmt: String? = null,
    @Json(name = "slug") val slug: String?,
    @Json(name = "status") val status: String? = null,
    @Json(name = "link") val link: String? = null,
    @Json(name = "title") val title: RenderedFieldDto?,
    @Json(name = "content") val content: RenderedFieldDto? = null,
    @Json(name = "excerpt") val excerpt: RenderedFieldDto? = null,
    @Json(name = "author") val authorId: Long? = null,
    @Json(name = "featured_media") val featuredMediaId: Long? = null,
    @Json(name = "categories") val categories: List<Long>? = null,
    @Json(name = "_embedded") val embedded: WpEmbeddedDto? = null
)

@JsonClass(generateAdapter = true)
data class WpPageDto(
    @Json(name = "id") val id: Long,
    @Json(name = "date") val date: String?,
    @Json(name = "slug") val slug: String?,
    @Json(name = "link") val link: String? = null,
    @Json(name = "title") val title: RenderedFieldDto?,
    @Json(name = "content") val content: RenderedFieldDto? = null,
    @Json(name = "excerpt") val excerpt: RenderedFieldDto? = null,
    @Json(name = "parent") val parent: Long? = null,
    @Json(name = "featured_media") val featuredMediaId: Long? = null,
    @Json(name = "_embedded") val embedded: WpEmbeddedDto? = null
)

@JsonClass(generateAdapter = true)
data class WpMediaDto(
    @Json(name = "id") val id: Long,
    @Json(name = "source_url") val sourceUrl: String?,
    @Json(name = "alt_text") val altText: String? = null,
    @Json(name = "media_details") val mediaDetails: WpMediaDetailsDto? = null
)

@JsonClass(generateAdapter = true)
data class WpMediaDetailsDto(
    @Json(name = "width") val width: Int? = null,
    @Json(name = "height") val height: Int? = null,
    @Json(name = "sizes") val sizes: Map<String, WpMediaSizeDto>? = null
)

@JsonClass(generateAdapter = true)
data class WpMediaSizeDto(
    @Json(name = "source_url") val sourceUrl: String?,
    @Json(name = "width") val width: Int? = null,
    @Json(name = "height") val height: Int? = null
)

@JsonClass(generateAdapter = true)
data class WpAuthorDto(
    @Json(name = "id") val id: Long,
    @Json(name = "name") val name: String?,
    @Json(name = "avatar_urls") val avatarUrls: Map<String, String>? = null
)

@JsonClass(generateAdapter = true)
data class WpTermDto(
    @Json(name = "id") val id: Long,
    @Json(name = "name") val name: String?,
    @Json(name = "slug") val slug: String? = null,
    @Json(name = "taxonomy") val taxonomy: String? = null
)

@JsonClass(generateAdapter = true)
data class WpCategoryDto(
    @Json(name = "id") val id: Long,
    @Json(name = "name") val name: String?,
    @Json(name = "slug") val slug: String? = null,
    @Json(name = "description") val description: String? = null,
    @Json(name = "count") val count: Int? = 0,
    @Json(name = "parent") val parent: Long? = 0
)

@JsonClass(generateAdapter = true)
data class WpCommentDto(
    @Json(name = "id") val id: Long,
    @Json(name = "post") val post: Long? = null,
    @Json(name = "parent") val parent: Long? = 0,
    @Json(name = "author_name") val authorName: String?,
    @Json(name = "author_avatar_urls") val authorAvatarUrls: Map<String, String>? = null,
    @Json(name = "date") val date: String?,
    @Json(name = "content") val content: RenderedFieldDto?
)

// ---- Auth DTOs ----

@JsonClass(generateAdapter = true)
data class JwtTokenRequestDto(
    @Json(name = "username") val username: String,
    @Json(name = "password") val password: String
)

@JsonClass(generateAdapter = true)
data class JwtTokenResponseDto(
    @Json(name = "token") val token: String?,
    @Json(name = "user_email") val userEmail: String? = null,
    @Json(name = "user_nicename") val userNicename: String? = null,
    @Json(name = "user_display_name") val userDisplayName: String? = null,
    // Some JWT plugins return an error payload with the same 200/403 shape
    @Json(name = "code") val code: String? = null,
    @Json(name = "message") val message: String? = null
)

@JsonClass(generateAdapter = true)
data class JwtValidateResponseDto(
    @Json(name = "code") val code: String?,
    @Json(name = "data") val data: JwtValidateDataDto? = null
)

@JsonClass(generateAdapter = true)
data class JwtValidateDataDto(
    @Json(name = "status") val status: Int? = null
)

@JsonClass(generateAdapter = true)
data class WpUserMeDto(
    @Json(name = "id") val id: Long,
    @Json(name = "name") val name: String?,
    @Json(name = "username") val username: String? = null,
    @Json(name = "email") val email: String? = null,
    @Json(name = "description") val description: String? = null,
    @Json(name = "avatar_urls") val avatarUrls: Map<String, String>? = null
)

@JsonClass(generateAdapter = true)
data class UpdateProfileRequestDto(
    @Json(name = "name") val name: String,
    @Json(name = "description") val description: String
)

@JsonClass(generateAdapter = true)
data class RegisterRequestDto(
    @Json(name = "username") val username: String,
    @Json(name = "email") val email: String,
    @Json(name = "password") val password: String,
    @Json(name = "name") val name: String
)

@JsonClass(generateAdapter = true)
data class RegisterResponseDto(
    @Json(name = "id") val id: Long? = null,
    @Json(name = "username") val username: String? = null,
    @Json(name = "email") val email: String? = null,
    @Json(name = "code") val code: String? = null,
    @Json(name = "message") val message: String? = null
)

@JsonClass(generateAdapter = true)
data class LostPasswordRequestDto(
    @Json(name = "user_login") val userLogin: String
)

@JsonClass(generateAdapter = true)
data class LostPasswordResponseDto(
    @Json(name = "code") val code: String? = null,
    @Json(name = "message") val message: String? = null,
    @Json(name = "data") val data: Any? = null
)

/** Generic WP-REST error envelope, e.g. {"code":"...","message":"...","data":{"status":401}} */
@JsonClass(generateAdapter = true)
data class WpErrorDto(
    @Json(name = "code") val code: String? = null,
    @Json(name = "message") val message: String? = null,
    @Json(name = "data") val data: WpErrorDataDto? = null
)

@JsonClass(generateAdapter = true)
data class WpErrorDataDto(
    @Json(name = "status") val status: Int? = null
)
