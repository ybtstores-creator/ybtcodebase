# ============================================================
# YBT Packing Service — ProGuard / R8 rules
# ============================================================

# --- Keep Moshi generated adapters & data classes ---
-keepclasseswithmembers class * {
    @com.squareup.moshi.FromJson <methods>;
}
-keepclasseswithmembers class * {
    @com.squareup.moshi.ToJson <methods>;
}
-keep @com.squareup.moshi.JsonQualifier interface *
-keepnames @com.squareup.moshi.JsonClass class *
-keep class com.ybt.packerservice.data.remote.dto.** { *; }
-keep class com.ybt.packerservice.data.remote.dto.**$* { *; }
-keepclassmembers class com.ybt.packerservice.data.remote.dto.** {
    <fields>;
    <init>(...);
}
-dontwarn com.squareup.moshi.**
-keep class kotlin.Metadata { *; }
-keepattributes Signature
-keepattributes RuntimeVisibleAnnotations
-keepattributes AnnotationDefault
# Moshi Kotlin reflective adapter needs generic signatures
-keep class * extends com.squareup.moshi.JsonAdapter

# --- Retrofit / OkHttp ---
-dontwarn okhttp3.**
-dontwarn okio.**
-dontwarn retrofit2.**
-keepattributes Exceptions
-keepclasseswithmembers class * {
    @retrofit2.http.* <methods>;
}
-keep,allowobfuscation,allowshrinking interface retrofit2.Call
-keep,allowobfuscation,allowshrinking class retrofit2.Response
-if interface * { @retrofit2.http.* <methods>; }
-keep,allowobfuscation interface <1>

# --- Obfuscate network layer implementation but keep API surface working ---
-keep interface com.ybt.packerservice.data.remote.api.** { *; }

# --- Hilt / Dagger ---
-keep class dagger.hilt.** { *; }
-keep class javax.inject.** { *; }
-keep class * extends dagger.hilt.android.HiltAndroidApp
-keep class **_HiltComponents$* { *; }
-keep class **_HiltModules$* { *; }
-keepclasseswithmembers class * {
    @dagger.hilt.android.AndroidEntryPoint <methods>;
}
-dontwarn dagger.hilt.**

# --- Room ---
-keep class androidx.room.** { *; }
-keep @androidx.room.Entity class *
-dontwarn androidx.room.paging.**

# --- Kotlin coroutines ---
-dontwarn kotlinx.coroutines.**
-keepnames class kotlinx.coroutines.internal.MainDispatcherFactory {}
-keepnames class kotlinx.coroutines.CoroutineExceptionHandler {}

# --- Never log tokens: keep our security wrapper unobfuscated for auditability, but not exported ---
-keep class com.ybt.packerservice.data.local.prefs.** { *; }

# General Android
-keepattributes *Annotation*
-keepattributes SourceFile,LineNumberTable
