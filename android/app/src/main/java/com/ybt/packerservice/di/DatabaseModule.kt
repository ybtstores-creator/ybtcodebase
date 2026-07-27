package com.ybt.packerservice.di

import android.content.Context
import androidx.room.Room
import com.ybt.packerservice.data.local.cache.PostDao
import com.ybt.packerservice.data.local.cache.YbtDatabase
import dagger.Module
import dagger.Provides
import dagger.hilt.InstallIn
import dagger.hilt.android.qualifiers.ApplicationContext
import dagger.hilt.components.SingletonComponent
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
object DatabaseModule {

    @Provides
    @Singleton
    fun provideYbtDatabase(@ApplicationContext context: Context): YbtDatabase =
        Room.databaseBuilder(context, YbtDatabase::class.java, YbtDatabase.DATABASE_NAME)
            .fallbackToDestructiveMigration()
            .build()

    @Provides
    @Singleton
    fun providePostDao(database: YbtDatabase): PostDao = database.postDao()
}
