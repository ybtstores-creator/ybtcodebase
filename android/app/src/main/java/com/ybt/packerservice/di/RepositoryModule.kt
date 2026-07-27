package com.ybt.packerservice.di

import com.ybt.packerservice.data.repository.PostRepositoryImpl
import com.ybt.packerservice.data.repository.UserRepositoryImpl
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.domain.repository.UserRepository
import dagger.Binds
import dagger.Module
import dagger.hilt.InstallIn
import dagger.hilt.components.SingletonComponent
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
abstract class RepositoryModule {

    @Binds
    @Singleton
    abstract fun bindPostRepository(impl: PostRepositoryImpl): PostRepository

    @Binds
    @Singleton
    abstract fun bindUserRepository(impl: UserRepositoryImpl): UserRepository
}
