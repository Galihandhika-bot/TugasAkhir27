package com.example.ukomp.ui.theme

import androidx.compose.ui.graphics.Color

// PlayBook Brand Colors
val Navy = Color(0xFF102A43)
val Ink = Color(0xFF182433)
val Coral = Color(0xFFFF725E)
val Mint = Color(0xFFE8F6F2)
val MintDark = Color(0xFFD1EDE5)
val CoralLight = Color(0xFFFFE8E4)
val CoralDark = Color(0xFFE85D4A)

val White = Color.White
val BackgroundLight = Color(0xFFF8FAFC)
val SurfaceLight = Color.White
val SurfaceVariantLight = Color(0xFFF1F5F9)

val TextPrimaryDark = Ink
val TextSecondaryDark = Color(0xFF4A5568)
val TextMutedDark = Color(0xFF94A3B8)
val TextOnPrimaryDark = White
val TextOnAccentDark = White

val TextPrimaryLight = Color(0xFFF3F6FA)
val TextSecondaryLight = Color(0xFFC3CCD8)
val TextMutedLight = Color(0xFF8A95A5)

val ErrorRed = Color(0xFFDC2626)
val ErrorLight = Color(0xFFFEF2F2)
val SuccessGreen = Color(0xFF16A34A)
val SuccessLight = Color(0xFFF0FDF4)
val WarningAmber = Color(0xFFD97706)
val WarningLight = Color(0xFFFFFBE6)

val BorderLight = Color(0xFFE2E8F0)
val BorderMedium = Color(0xFFCBD5E1)
val DividerLight = Color(0xFFE2E8F0)

// Neutral surface ramp. Material3's baseline container colours are purple-tinted
// (#F7F2FA family); defining our own cool-grey ramp stops every Card/NavigationBar
// from looking like default template chrome.
val SurfaceContainerLowest = White
val SurfaceContainerLow = Color(0xFFF7F9FC)
val SurfaceContainer = Color(0xFFF1F5F9)
val SurfaceContainerHigh = Color(0xFFE9EFF6)
val SurfaceContainerHighest = Color(0xFFDEE6EF)
val SurfaceDim = Color(0xFFE3EAF2)
val SurfaceBright = White

val OverlayScrim = Color(0xCC000000)
val OverlayLight = Color(0x80000000)

// Light Color Scheme for Material3
val LightColorScheme = androidx.compose.material3.lightColorScheme(
    primary = Navy,
    onPrimary = White,
    primaryContainer = Mint,
    onPrimaryContainer = Ink,
    secondary = Coral,
    onSecondary = White,
    secondaryContainer = CoralLight,
    onSecondaryContainer = Ink,
    tertiary = Mint,
    onTertiary = Ink,
    tertiaryContainer = Mint,
    onTertiaryContainer = Ink,
    error = ErrorRed,
    onError = White,
    errorContainer = ErrorLight,
    onErrorContainer = ErrorRed,
    background = BackgroundLight,
    onBackground = TextPrimaryDark,
    surface = SurfaceLight,
    onSurface = TextPrimaryDark,
    surfaceVariant = SurfaceVariantLight,
    onSurfaceVariant = TextSecondaryDark,
    surfaceTint = Navy,
    surfaceContainerLowest = SurfaceContainerLowest,
    surfaceContainerLow = SurfaceContainerLow,
    surfaceContainer = SurfaceContainer,
    surfaceContainerHigh = SurfaceContainerHigh,
    surfaceContainerHighest = SurfaceContainerHighest,
    surfaceDim = SurfaceDim,
    surfaceBright = SurfaceBright,
    outline = BorderMedium,
    outlineVariant = BorderLight,
    scrim = OverlayScrim,
    inverseSurface = Ink,
    inverseOnSurface = White,
    inversePrimary = Mint
)

// Dark Color Scheme for Material3
val DarkColorScheme = androidx.compose.material3.darkColorScheme(
    // Coral stays the action colour in dark mode; mint would look like a disabled button.
    primary = Coral,
    onPrimary = White,
    primaryContainer = Color(0xFF1B3A5A),
    onPrimaryContainer = Mint,
    secondary = Color(0xFFFFB4A8),
    onSecondary = Ink,
    secondaryContainer = CoralDark,
    onSecondaryContainer = White,
    tertiary = Coral,
    onTertiary = Ink,
    tertiaryContainer = CoralDark,
    onTertiaryContainer = White,
    error = Color(0xFFFCA5A5),
    onError = Ink,
    errorContainer = Color(0xFF991B1B),
    onErrorContainer = Color(0xFFFECACA),
    background = Ink,
    onBackground = TextPrimaryLight,
    surface = Navy,
    onSurface = TextPrimaryLight,
    surfaceVariant = Color(0xFF1E3A5C),
    onSurfaceVariant = TextSecondaryLight,
    surfaceTint = Coral,
    surfaceContainerLowest = Color(0xFF0B1622),
    surfaceContainerLow = Color(0xFF12202F),
    surfaceContainer = Color(0xFF16283A),
    surfaceContainerHigh = Color(0xFF1B3145),
    surfaceContainerHighest = Color(0xFF203A52),
    surfaceDim = Color(0xFF0B1622),
    surfaceBright = Color(0xFF27415C),
    outline = Color(0xFF3D5A7A),
    outlineVariant = Color(0xFF2A4A6A),
    scrim = OverlayScrim,
    inverseSurface = BackgroundLight,
    inverseOnSurface = Ink,
    inversePrimary = Navy
)

/**
 * Status semantik (sukses / peringatan / bahaya).
 *
 * Material3 hanya menyediakan error. Sebelumnya layar memakai hijau/amber
 * literal yang hanya enak dibaca di tema terang, sehingga badge jadi pudar saat
 * mode gelap. Pasangan di bawah dipilih per tema dan dipakai lewat
 * [LocalSemanticColors] supaya satu status tampil sama di semua layar.
 */
data class SemanticColors(
    val success: Color,
    val successContainer: Color,
    val warning: Color,
    val warningContainer: Color,
    val danger: Color,
    val dangerContainer: Color
)

enum class StatusTone { Success, Warning, Danger, Neutral }

val LightSemanticColors = SemanticColors(
    success = SuccessGreen,
    successContainer = SuccessLight,
    warning = WarningAmber,
    warningContainer = WarningLight,
    danger = ErrorRed,
    dangerContainer = ErrorLight
)

val DarkSemanticColors = SemanticColors(
    success = Color(0xFF6EE7A8),
    successContainer = Color(0xFF143726),
    warning = Color(0xFFFBBF24),
    warningContainer = Color(0xFF3A2A08),
    danger = Color(0xFFFCA5A5),
    dangerContainer = Color(0xFF3D1518)
)

val LocalSemanticColors = androidx.compose.runtime.staticCompositionLocalOf { LightSemanticColors }

/** Warna teks + latar untuk satu status, mengikuti tema aktif. */
@androidx.compose.runtime.Composable
fun statusColors(tone: StatusTone): Pair<Color, Color> {
    val colors = LocalSemanticColors.current
    val scheme = androidx.compose.material3.MaterialTheme.colorScheme
    return when (tone) {
        StatusTone.Success -> colors.success to colors.successContainer
        StatusTone.Warning -> colors.warning to colors.warningContainer
        StatusTone.Danger -> colors.danger to colors.dangerContainer
        StatusTone.Neutral -> scheme.onSurfaceVariant to scheme.surfaceVariant
    }
}