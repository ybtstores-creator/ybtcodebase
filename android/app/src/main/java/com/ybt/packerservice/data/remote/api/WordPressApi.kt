package com.ybt.packerservice.data.remote.api

import com.ybt.packerservice.data.remote.dto.JwtTokenRequestDto
import com.ybt.packerservice.data.remote.dto.JwtTokenResponseDto
import com.ybt.packerservice.data.remote.dto.JwtValidateResponseDto
import com.ybt.packerservice.data.remote.dto.LostPasswordRequestDto
import com.ybt.packerservice.data.remote.dto.LostPasswordResponseDto
import com.ybt.packerservice.data.remote.dto.RegisterRequestDto
import com.ybt.packerservice.data.remote.dto.RegisterResponseDto
import com.ybt.packerservice.data.remote.dto.UpdateProfileRequestDto
import com.ybt.packerservice.data.remote.dto.WpCategoryDto
import com.ybt.packerservice.data.remote.dto.WpCommentDto
import com.ybt.packerservice.data.remote.dto.WpMediaDto
import com.ybt.packerservice.data.remote.dto.WpPageDto
import com.ybt.packerservice.data.remote.dto.WpPostDto
import com.ybt.packerservice.data.remote.dto.WpUserMeDto
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Path
import retrofit2.http.POST
import retrofit2.http.Query

/**
 * Retrofit interface exposing ONLY user-facing (public + own-account) WordPress
 * REST endpoints. Admin/list-users/settings/theme/plugin routes are intentionally
 * NOT declared anywhere in this app.
 */
interface WordPressApi {

    // ---------------------------------------------------------------
    // Public (Guest) endpoints
    // ---------------------------------------------------------------

    @GET("wp/v2/posts")
    suspend fun getPosts(
        @Query("status") status: String = "publish",
        @Query("per_page") perPage: Int = 10,
        @Query("page") page: Int = 1,
        @Query("_embed") embed: Boolean = true,
        @Query("categories") categories: Long? = null
    ): Response<List<WpPostDto>>

    @GET("wp/v2/posts/{id}")
    suspend fun getPostById(
        @Path("id") id: Long,
        @Query("_embed") embed: Boolean = true
    ): Response<WpPostDto>

    @GET("wp/v2/pages")
    suspend fun getPages(
        @Query("status") status: String = "publish",
        @Query("_embed") embed: Boolean = true
    ): Response<List<WpPageDto>>

    @GET("wp/v2/pages/{id}")
    suspend fun getPageById(
        @Path("id") id: Long,
        @Query("_embed") embed: Boolean = true
    ): Response<WpPageDto>

    @GET("wp/v2/media/{id}")
    suspend fun getMediaById(@Path("id") id: Long): Response<WpMediaDto>

    @GET("wp/v2/categories")
    suspend fun getCategories(
        @Query("per_page") perPage: Int = 100
    ): Response<List<WpCategoryDto>>

    @GET("wp/v2/comments")
    suspend fun getComments(
        @Query("post") postId: Long,
        @Query("per_page") perPage: Int = 50
    ): Response<List<WpCommentDto>>

    // ---------------------------------------------------------------
    // Auth (regular users only)
    // ---------------------------------------------------------------

    @POST("jwt-auth/v1/token")
    suspend fun login(@Body body: JwtTokenRequestDto): Response<JwtTokenResponseDto>

    @POST("jwt-auth/v1/token/validate")
    suspend fun validateToken(): Response<JwtValidateResponseDto>

    @GET("wp/v2/users/me")
    suspend fun getCurrentUser(): Response<WpUserMeDto>

    @POST("wp/v2/users/me")
    suspend fun updateCurrentUser(@Body body: UpdateProfileRequestDto): Response<WpUserMeDto>

    @POST("wp/v2/users/register")
    suspend fun register(@Body body: RegisterRequestDto): Response<RegisterResponseDto>

    @POST("wp/v2/users/lost-password")
    suspend fun lostPassword(@Body body: LostPasswordRequestDto): Response<LostPasswordResponseDto>
}
