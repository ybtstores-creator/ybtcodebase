package com.ybt.packerservice.data.local.cache

import androidx.room.Database
import androidx.room.RoomDatabase

/**
 * Local offline cache — public posts ONLY. No auth tokens, no user PII
 * are ever persisted in this database.
 */
@Database(
    entities = [PostEntity::class],
    version = 1,
    exportSchema = false
)
abstract class YbtDatabase : RoomDatabase() {
    abstract fun postDao(): PostDao

    companion object {
        const val DATABASE_NAME = "ybt_cache.db"
    }
}
