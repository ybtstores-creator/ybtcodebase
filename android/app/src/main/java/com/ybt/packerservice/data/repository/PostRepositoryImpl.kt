package com.ybt.packerservice.data.repository

import com.ybt.packerservice.data.local.cache.PostDao
import com.ybt.packerservice.data.local.cache.PostEntity
import com.ybt.packerservice.data.remote.api.WordPressApi
import com.ybt.packerservice.data.remote.dto.WpPageDto
import com.ybt.packerservice.data.remote.dto.WpPostDto
import com.ybt.packerservice.domain.model.Category
import com.ybt.packerservice.domain.model.Comment
import com.ybt.packerservice.domain.model.PageContent
import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.util.DateFormatter
import com.ybt.packerservice.util.Result
import com.ybt.packerservice.util.stripHtml
import com.ybt.packerservice.util.toFriendlyMessage
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class PostRepositoryImpl @Inject constructor(
    private val api: WordPressApi,
    private val postDao: PostDao
) : PostRepository {

    override fun observeCachedPosts(): Flow<List<Post>> =
        postDao.observeAllCachedPosts().map { entities -> entities.map { it.toDomain() } }

    override suspend fun getPosts(page: Int, pageSize: Int, categoryId: Long?): Result<List<Post>> {
        return try {
            val response = api.getPosts(page = page, perPage = pageSize, categories = categoryId)
            if (response.isSuccessful) {
                val dtos = response.body().orEmpty()
                val posts = dtos.map { it.toDomain() }
                // Only cache the unfiltered public feed (category filtering is not persisted).
                if (categoryId == null) {
                    postDao.clearPage(page)
                    postDao.insertAll(posts.map { it.toEntity(page) })
                }
                Result.Success(posts)
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun getPostById(id: Long): Result<Post> {
        return try {
            val response = api.getPostById(id)
            if (response.isSuccessful) {
                val body = response.body()
                if (body != null) Result.Success(body.toDomain())
                else Result.Error("Post not found.")
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun getPages(): Result<List<PageContent>> {
        return try {
            val response = api.getPages()
            if (response.isSuccessful) {
                Result.Success(response.body().orEmpty().map { it.toDomain() })
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun getPageById(id: Long): Result<PageContent> {
        return try {
            val response = api.getPageById(id)
            if (response.isSuccessful) {
                val body = response.body()
                if (body != null) Result.Success(body.toDomain())
                else Result.Error("Page not found.")
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun getCategories(): Result<List<Category>> {
        return try {
            val response = api.getCategories()
            if (response.isSuccessful) {
                Result.Success(response.body().orEmpty().map {
                    Category(
                        id = it.id,
                        name = it.name.orEmpty(),
                        slug = it.slug.orEmpty(),
                        description = it.description.orEmpty(),
                        postCount = it.count ?: 0
                    )
                })
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun getComments(postId: Long): Result<List<Comment>> {
        return try {
            val response = api.getComments(postId)
            if (response.isSuccessful) {
                Result.Success(response.body().orEmpty().map {
                    Comment(
                        id = it.id,
                        postId = it.post ?: postId,
                        authorName = it.authorName.orEmpty().ifBlank { "Anonymous" },
                        authorAvatarUrl = it.authorAvatarUrls?.values?.lastOrNull(),
                        dateDisplay = DateFormatter.format(it.date),
                        contentHtml = it.content?.rendered.orEmpty()
                    )
                })
            } else {
                Result.Error(mapHttpError(response.code()))
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun clearCache() {
        postDao.clearAll()
    }

    private fun mapHttpError(code: Int): String = when (code) {
        404 -> "Content not found."
        429 -> "Too many requests. Please try again shortly."
        in 500..599 -> "The server is currently unavailable. Please try again later."
        else -> "Something went wrong. Please try again."
    }
}

// ---- Mapping helpers ----

private fun WpPostDto.toDomain(): Post {
    val author = embedded?.author?.firstOrNull()
    val media = embedded?.featuredMedia?.firstOrNull()
    val terms = embedded?.terms?.flatten().orEmpty()
        .filter { it.taxonomy == "category" || it.taxonomy == null }

    return Post(
        id = id,
        title = title?.rendered.orEmpty().stripHtml(),
        excerpt = excerpt?.rendered.orEmpty().stripHtml(),
        contentHtml = content?.rendered.orEmpty(),
        dateDisplay = DateFormatter.format(date),
        link = link.orEmpty(),
        featuredImageUrl = media?.sourceUrl,
        authorId = authorId ?: author?.id ?: 0L,
        authorName = author?.name.orEmpty().ifBlank { "YBT Packing Service" },
        authorAvatarUrl = author?.avatarUrls?.values?.lastOrNull(),
        categories = terms.map {
            Category(id = it.id, name = it.name.orEmpty(), slug = it.slug.orEmpty(), description = "", postCount = 0)
        }
    )
}

private fun WpPageDto.toDomain(): PageContent {
    val media = embedded?.featuredMedia?.firstOrNull()
    return PageContent(
        id = id,
        title = title?.rendered.orEmpty().stripHtml(),
        contentHtml = content?.rendered.orEmpty(),
        dateDisplay = DateFormatter.format(date),
        link = link.orEmpty(),
        featuredImageUrl = media?.sourceUrl
    )
}

private fun Post.toEntity(page: Int): PostEntity = PostEntity(
    id = id,
    title = title,
    excerpt = excerpt,
    contentHtml = contentHtml,
    date = dateDisplay,
    link = link,
    featuredImageUrl = featuredImageUrl,
    authorId = authorId,
    authorName = authorName,
    authorAvatarUrl = authorAvatarUrl,
    categoryIdsCsv = categories.joinToString(",") { it.id.toString() },
    categoryNamesCsv = categories.joinToString(",") { it.name },
    page = page,
    cachedAtEpochMs = System.currentTimeMillis()
)

private fun PostEntity.toDomain(): Post {
    val ids = categoryIdsCsv.split(",").filter { it.isNotBlank() }
    val names = categoryNamesCsv.split(",").filter { it.isNotBlank() }
    val categories = ids.zip(names).map { (id, name) ->
        Category(id = id.toLongOrNull() ?: 0L, name = name, slug = "", description = "", postCount = 0)
    }
    return Post(
        id = id,
        title = title,
        excerpt = excerpt,
        contentHtml = contentHtml,
        dateDisplay = date,
        link = link,
        featuredImageUrl = featuredImageUrl,
        authorId = authorId,
        authorName = authorName,
        authorAvatarUrl = authorAvatarUrl,
        categories = categories
    )
}
