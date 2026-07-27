package com.ybt.packerservice.presentation.theme

import android.app.Activity
import android.os.Build
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.SideEffect
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

/** User-selectable theme preference, persisted via DataStore. */
enum class ThemeMode { LIGHT, DARK, SYSTEM }

/**
 * Extended brand colors that Material3's ColorScheme has no slot for
 * (gold accents, dividers, ripple tint, blockquote background, etc.)
 */
data class YbtExtendedColors(
    val gold: Color,
    val onGold: Color,
    val divider: Color,
    val rippleGreen: Color,
    val textSecondary: Color,
    val greenLink: Color,
    val blockquoteBg: Color,
    val cardSurface: Color
)

private val LightExtendedColors = YbtExtendedColors(
    gold = GoldAccentLight,
    onGold = OnGoldLight,
    divider = DividerLight,
    rippleGreen = RippleGreenLight,
    textSecondary = TextSecondaryLight,
    greenLink = GreenLinkLight,
    blockquoteBg = BlockquoteBgLight,
    cardSurface = CardLight
)

private val DarkExtendedColors = YbtExtendedColors(
    gold = GoldAccentDark,
    onGold = OnGoldDark,
    divider = DividerDark,
    rippleGreen = RippleGreenDark,
    textSecondary = TextSecondaryDark,
    greenLink = GreenLinkDark,
    blockquoteBg = BlockquoteBgDark,
    cardSurface = CardDark
)

val LocalYbtExtendedColors = staticCompositionLocalOf { LightExtendedColors }

private val LightColors = lightColorScheme(
    primary = GreenPrimaryLight,
    onPrimary = OnGreenLight,
    secondary = GoldAccentLight,
    onSecondary = OnGoldLight,
    tertiary = GoldAccentLight,
    background = BackgroundLight,
    onBackground = Color(0xFF1A1A1A),
    surface = SurfaceLight,
    onSurface = Color(0xFF1A1A1A),
    surfaceVariant = Color(0xFFE7E7E7),
    error = ErrorLight,
    onError = Color.White,
    outline = Color(0xFFBDBDBD)
)

private val DarkColors = darkColorScheme(
    primary = GreenPrimaryDark,
    onPrimary = OnGreenDark,
    secondary = GoldAccentDark,
    onSecondary = OnGoldDark,
    tertiary = GoldAccentDark,
    background = BackgroundDark,
    onBackground = Color(0xFFEDEDED),
    surface = SurfaceDark,
    onSurface = Color(0xFFEDEDED),
    surfaceVariant = Color(0xFF2A2A2A),
    error = ErrorDark,
    onError = Color(0xFF3D0300),
    outline = Color(0xFF5C5C5C)
)

@Composable
fun YbtPackingServiceTheme(
    themeMode: ThemeMode = ThemeMode.SYSTEM,
    dynamicColor: Boolean = false, // Brand colors take precedence over Material You
    content: @Composable () -> Unit
) {
    val systemDark = isSystemInDarkTheme()
    val useDarkTheme = when (themeMode) {
        ThemeMode.LIGHT -> false
        ThemeMode.DARK -> true
        ThemeMode.SYSTEM -> systemDark
    }

    val colorScheme = if (useDarkTheme) DarkColors else LightColors
    val extendedColors = if (useDarkTheme) DarkExtendedColors else LightExtendedColors

    val view = LocalView.current
    if (!view.isInEditMode) {
        SideEffect {
            val activity = view.context as? Activity ?: return@SideEffect
            val window = activity.window
            WindowCompat.setDecorFitsSystemWindows(window, false)
            window.statusBarColor = Color.Transparent.toArgb()
            window.navigationBarColor = Color.Transparent.toArgb()
            val controller = WindowCompat.getInsetsController(window, view)
            controller.isAppearanceLightStatusBars = !useDarkTheme
            controller.isAppearanceLightNavigationBars = !useDarkTheme
        }
    }

    CompositionLocalProvider(LocalYbtExtendedColors provides extendedColors) {
        MaterialTheme(
            colorScheme = colorScheme,
            typography = YbtTypography,
            shapes = YbtShapes,
            content = content
        )
    }
}

/** Convenience accessor: `YbtTheme.colors` for brand-specific colors not in MaterialTheme. */
object YbtTheme {
    val colors: YbtExtendedColors
        @Composable
        get() = LocalYbtExtendedColors.current
}
