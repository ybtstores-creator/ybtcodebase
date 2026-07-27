package com.ybt.packerservice.domain.usecase

import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.util.Result
import javax.inject.Inject

class GetPostsUseCase @Inject constructor(
    private val repository: PostRepository
) {
    suspend operator fun invoke(page: Int, categoryId: Long? = null): Result<List<Post>> =
        repository.getPosts(page = page, categoryId = categoryId)
}

class GetPostDetailUseCase @Inject constructor(
    private val repository: PostRepository
) {
    suspend operator fun invoke(id: Long): Result<Post> = repository.getPostById(id)
}
