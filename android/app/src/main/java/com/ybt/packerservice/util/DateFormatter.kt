package com.ybt.packerservice.util

import java.text.SimpleDateFormat
import java.time.OffsetDateTime
import java.time.format.DateTimeFormatter
import java.time.format.DateTimeParseException
import java.util.Locale

/** Formats WordPress ISO8601 date strings (e.g. "2024-05-01T12:30:00") into readable dates. */
object DateFormatter {
    private val displayFormatter = DateTimeFormatter.ofPattern("MMM d, yyyy", Locale.getDefault())

    fun format(isoDate: String?): String {
        if (isoDate.isNullOrBlank()) return ""
        return try {
            val normalized = if (!isoDate.endsWith("Z") && !isoDate.contains("+")) "${isoDate}Z" else isoDate
            val parsed = OffsetDateTime.parse(normalized)
            parsed.format(displayFormatter)
        } catch (e: DateTimeParseException) {
            legacyParse(isoDate)
        } catch (e: Exception) {
            isoDate.take(10)
        }
    }

    private fun legacyParse(isoDate: String): String = try {
        val input = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss", Locale.getDefault())
        val output = SimpleDateFormat("MMM d, yyyy", Locale.getDefault())
        output.format(input.parse(isoDate) ?: return isoDate.take(10))
    } catch (e: Exception) {
        isoDate.take(10)
    }
}
