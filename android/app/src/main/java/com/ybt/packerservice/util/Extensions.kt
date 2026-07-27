package com.ybt.packerservice.util

object Constants {
    const val DEFAULT_PAGE_SIZE = 10
    const val PAGINATION_THRESHOLD = 3 // load more when N items from end
    const val BIO_MAX_LENGTH = 500
    const val MIN_PASSWORD_LENGTH = 6
    const val MIN_NAME_LENGTH = 2
}

/** Strips HTML tags for plain-text previews (e.g. excerpts pulled from WP rendered HTML). */
fun String.stripHtml(): String =
    this.replace(Regex("<[^>]*>"), "")
        .replace("&nbsp;", " ")
        .replace("&#8217;", "\u2019")
        .replace("&#8216;", "\u2018")
        .replace("&#8220;", "\u201C")
        .replace("&#8221;", "\u201D")
        .replace("&amp;", "&")
        .replace("&hellip;", "\u2026")
        .replace("[&hellip;]", "\u2026")
        .trim()

fun isValidEmail(email: String): Boolean =
    android.util.Patterns.EMAIL_ADDRESS.matcher(email).matches()
