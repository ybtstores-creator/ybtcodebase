package com.ybt.packerservice.presentation.theme

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Shapes
import androidx.compose.ui.unit.dp

/** One UI 6+ shape system — 20dp card radius, 28dp FAB radius. */
val YbtShapes = Shapes(
    extraSmall = RoundedCornerShape(8.dp),
    small = RoundedCornerShape(12.dp),
    medium = RoundedCornerShape(16.dp),
    large = RoundedCornerShape(20.dp),
    extraLarge = RoundedCornerShape(28.dp)
)

val CardCornerRadius = 20.dp
val CardElevation = 4.dp
val CardInternalPadding = 16.dp
val GoldAccentStripWidth = 4.dp
val FabCornerRadius = 28.dp
val ListItemSpacing = 12.dp
val MinTouchTarget = 48.dp
