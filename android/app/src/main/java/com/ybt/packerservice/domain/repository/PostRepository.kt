package com.ybt.packerservice.domain.repository

import com.ybt.packerservice.domain.model.Category
import com.ybt.packerservice.domain.model.Comment
import com.ybt.packerservice.domain.model.PageContent
import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.util.Result
import kotlinx.coroutines.flow.Flow

interface PostRepository {

    /** Cached posts (public only) for instant/offline display. */
    fun observeCachedPosts(): Flow<List<Post>>

    suspend fun getPosts(page: Int, pageSize: Int = 10, categoryId: Long? = null): Result<List<Post>>

    suspend fun getPostById(id: Long): Result<Post>

    suspend fun getPages(): Result<List<PageContent>>

    suspend fun getPageById(id: Long): Result<PageContent>

    suspend fun getCategories(): Result<List<Category>>

    suspend fun getComments(postId: Long): Result<List<Comment>>

    suspend fun clearCache()
}
