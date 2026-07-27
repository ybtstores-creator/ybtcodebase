# YBT Packing Service — Android App

Native Android mirror of the [YBT Packing Service](https://www.ybtpackingservice.com)
WordPress site for **regular users only** (Login / Register / Continue as Guest).

## Tech Stack

- 100% Kotlin + Jetpack Compose (zero XML layouts, except the pre-Compose splash theme)
- MVVM + Clean Architecture (`data` / `domain` / `presentation`)
- Hilt for dependency injection
- Retrofit2 + Moshi for networking (no Gson)
- Room for offline caching of **public posts only**
- EncryptedSharedPreferences (AndroidKeyStore AES-256) for JWT storage
- Jetpack Navigation Compose
- Coil for image loading
- Samsung One UI 6+ inspired design system (green `#2E7D32` / gold `#FFB300` brand palette)

## Project Structure

```
app/src/main/java/com/ybt/packerservice/
  di/                  Hilt modules (NetworkModule, DatabaseModule, RepositoryModule)
  data/
    remote/api/        WordPressApi (Retrofit) — user-facing endpoints only
    remote/dto/         Moshi DTOs
    remote/interceptor/ AuthInterceptor (JWT bearer + 401 auto-logout)
    local/cache/        Room DB (public posts cache)
    local/prefs/        EncryptedSharedPreferences token store, session bus, theme prefs
    repository/         PostRepositoryImpl, UserRepositoryImpl
  domain/
    model/               Post, Category, Comment, UserProfile, PageContent
    repository/          Repository interfaces
    usecase/             Login/Register/UpdateProfile/PasswordReset/GetPosts use cases
  presentation/
    theme/               Color.kt, Theme.kt, Type.kt, Shape.kt
    components/          Buttons, text fields, cards, top bar, bottom nav, shimmer, states
    screens/             9 screens + Pages/PageDetail, each with its own ViewModel
    navigation/          Screen sealed class + NavHost with per-transition animations
  MainActivity.kt / MainViewModel.kt / YbtApplication.kt
```

## Endpoints Wired (exactly per spec — nothing more)

**Public:** `GET /wp/v2/posts`, `/wp/v2/posts/{id}?_embed`, `/wp/v2/pages`,
`/wp/v2/pages/{id}?_embed`, `/wp/v2/media/{id}`, `/wp/v2/categories`,
`/wp/v2/comments?post={id}`.

**Auth (own account only):** `POST jwt-auth/v1/token`, `POST jwt-auth/v1/token/validate`,
`GET /wp/v2/users/me`, `POST /wp/v2/users/me`, `POST /wp/v2/users/register`,
`POST /wp/v2/users/lost-password`.

Admin/list-user/settings/theme/plugin routes are **not** declared anywhere in the
Retrofit interface, per the security requirements.

## Security

- JWT is stored **only** in `EncryptedSharedPreferences` (AES-256, AndroidKeyStore-backed).
  Never written to plain SharedPreferences, never logged.
- `AuthInterceptor` attaches `Authorization: Bearer <token>` to authenticated calls only
  (login/register/lost-password are explicitly excluded), and on any `401` it clears the
  token + in-memory user + Room post cache, then broadcasts a `SessionEvent.ForceLogout`
  that the nav graph listens for to redirect to Welcome.
- `network_security_config.xml` blocks cleartext traffic entirely; an OkHttp interceptor
  also fails fast on any non-HTTPS request as defense-in-depth.
- Logging interceptor redacts the `Authorization` header and is disabled (`NONE`) in
  release builds; no token/email/password is ever passed to `Log`/`Timber` calls.
- ProGuard/R8 rules keep Moshi-generated adapters/data classes and Hilt components while
  the network layer implementation is otherwise obfuscated in release builds.

## Building

This sandbox has no outbound access to Maven/Google's Maven repos, so the project could
not be compiled here. To build locally:

```bash
cd android
./gradlew wrapper --gradle-version 8.7   # regenerates gradle-wrapper.jar if missing
./gradlew assembleDebug
```

Requires: JDK 17, Android SDK (compileSdk 34, minSdk 24), and network access to
`dl.google.com` / `repo1.maven.org` for the first sync.
