package com.ybt.packerservice.data.local.cache

import androidx.room.Dao
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import kotlinx.coroutines.flow.Flow

@Dao
interface PostDao {

    @Query("SELECT * FROM cached_posts ORDER BY page ASC, cachedAtEpochMs DESC")
    fun observeAllCachedPosts(): Flow<List<PostEntity>>

    @Query("SELECT * FROM cached_posts WHERE page = :page ORDER BY cachedAtEpochMs DESC")
    suspend fun getPostsForPage(page: Int): List<PostEntity>

    @Query("SELECT * FROM cached_posts WHERE id = :id LIMIT 1")
    suspend fun getPostById(id: Long): PostEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAll(posts: List<PostEntity>)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(post: PostEntity)

    @Query("DELETE FROM cached_posts WHERE page = :page")
    suspend fun clearPage(page: Int)

    @Query("DELETE FROM cached_posts")
    suspend fun clearAll()
}
