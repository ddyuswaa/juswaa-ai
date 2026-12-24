<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

/**
 * Reads selectable text from an uploaded PDF file.
 */
class PdfTextExtractor
{
    /** Maximum number of characters kept from one PDF. */
    public const int MAX_TEXT_LENGTH = 20000;

    private const string TRUNCATION_NOTE = "\n\n[The rest of this PDF was cut because it is too long.]";

    /**
     * Extract and clean the text of a PDF. Returns an empty string when the
     * PDF has no readable text.
     */
    public function extract(string $path): string
    {
        $text = (new Parser)->parseFile($path)->getText();

        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = trim($text);

        if (mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            $limit = self::MAX_TEXT_LENGTH - mb_strlen(self::TRUNCATION_NOTE);
            $text = rtrim(mb_substr($text, 0, $limit)).self::TRUNCATION_NOTE;
        }

        return $text;
    }
}
