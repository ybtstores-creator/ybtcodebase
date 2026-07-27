package com.ybt.packerservice.domain.usecase

import com.ybt.packerservice.domain.model.UserProfile
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.util.Result
import com.ybt.packerservice.util.isValidEmail
import javax.inject.Inject

class LoginUseCase @Inject constructor(
    private val repository: UserRepository
) {
    suspend operator fun invoke(username: String, password: String): Result<UserProfile> {
        if (username.isBlank() || password.isBlank()) {
            return Result.Error("Please enter both username/email and password.")
        }
        return repository.login(username.trim(), password)
    }
}

class RegisterUseCase @Inject constructor(
    private val repository: UserRepository
) {
    suspend operator fun invoke(
        name: String,
        email: String,
        username: String,
        password: String,
        confirmPassword: String
    ): Result<UserProfile> {
        if (name.isBlank() || email.isBlank() || username.isBlank() || password.isBlank()) {
            return Result.Error("All fields are required.")
        }
        if (!isValidEmail(email)) {
            return Result.Error("Please enter a valid email address.")
        }
        if (password.length < 6) {
            return Result.Error("Password must be at least 6 characters.")
        }
        if (password != confirmPassword) {
            return Result.Error("Passwords do not match.")
        }
        return repository.register(username.trim(), email.trim(), password, name.trim())
    }
}

class UpdateProfileUseCase @Inject constructor(
    private val repository: UserRepository
) {
    suspend operator fun invoke(name: String, description: String): Result<UserProfile> {
        if (name.trim().length < 2) {
            return Result.Error("Name must be at least 2 characters.")
        }
        if (description.length > 500) {
            return Result.Error("Bio must be 500 characters or fewer.")
        }
        return repository.updateProfile(name.trim(), description)
    }
}

class RequestPasswordResetUseCase @Inject constructor(
    private val repository: UserRepository
) {
    suspend operator fun invoke(userLogin: String): Result<Unit> {
        if (userLogin.isBlank()) {
            return Result.Error("Please enter your username or email.")
        }
        return repository.requestPasswordReset(userLogin.trim())
    }
}
