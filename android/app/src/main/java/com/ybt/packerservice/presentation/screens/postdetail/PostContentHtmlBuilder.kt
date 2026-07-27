package com.ybt.packerservice.presentation.screens.postdetail

/**
 * Wraps WordPress post HTML content with brand-styled CSS for WebView rendering.
 * Adapts colors based on the current theme (light/dark).
 */
object PostContentHtmlBuilder {

    fun build(bodyHtml: String, isDarkTheme: Boolean): String {
        val backgroundColor = if (isDarkTheme) "#121212" else "#FFFFFF"
        val textColor = if (isDarkTheme) "#EDEDED" else "#1A1A1A"
        val linkColor = if (isDarkTheme) "#4CAF50" else "#2E7D32"
        val blockquoteBg = if (isDarkTheme) "#1B2E1C" else "#E8F5E9"
        val blockquoteBorder = if (isDarkTheme) "#4CAF50" else "#2E7D32"
        val codeBg = if (isDarkTheme) "#1E1E1E" else "#F0F0F0"
        val codeText = if (isDarkTheme) "#EDEDED" else "#1A1A1A"

        return """
            <!DOCTYPE html>
            <html>
            <head>
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <style>
                    body {
                        font-family: Roboto, sans-serif;
                        font-size: 16px;
                        line-height: 1.6;
                        color: $textColor;
                        background-color: $backgroundColor;
                        margin: 0;
                        padding: 4px 2px;
                        word-wrap: break-word;
                    }
                    a { color: $linkColor; text-decoration: none; font-weight: 500; }
                    img, iframe, video {
                        max-width: 100%;
                        height: auto;
                        border-radius: 12px;
                        display: block;
                        margin: 12px auto;
                    }
                    blockquote {
                        border-left: 4px solid $blockquoteBorder;
                        background-color: $blockquoteBg;
                        margin: 16px 0;
                        padding: 12px 16px;
                        border-radius: 8px;
                        font-style: italic;
                    }
                    pre, code {
                        background-color: $codeBg;
                        color: $codeText;
                        font-family: 'monospace';
                        border-radius: 8px;
                        padding: 2px 6px;
                    }
                    pre {
                        padding: 12px;
                        overflow-x: auto;
                    }
                    h1, h2, h3, h4 { font-weight: 300; color: $textColor; }
                    table { width: 100%; border-collapse: collapse; }
                    td, th { border: 1px solid ${if (isDarkTheme) "#333" else "#ddd"}; padding: 8px; }
                </style>
            </head>
            <body>
                $bodyHtml
            </body>
            </html>
        """.trimIndent()
    }
}
