<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Reads the text of an uploaded project reference file.
 */
class ProjectFileText
{
    /**
     * Extract and clean the text of a PDF or text file. Returns an empty string
     * when the file has no readable text.
     */
    public function extract(UploadedFile $file, PdfTextExtractor $pdfTextExtractor): string
    {
        if ($file->getMimeType() === 'application/pdf') {
            return $pdfTextExtractor->extract((string) $file->getRealPath());
        }

        $text = mb_convert_encoding((string) $file->get(), 'UTF-8', 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = trim($text);

        if (mb_strlen($text) > PdfTextExtractor::MAX_TEXT_LENGTH) {
            $note = "\n\n[The rest of this file was cut because it is too long.]";
            $limit = PdfTextExtractor::MAX_TEXT_LENGTH - mb_strlen($note);
            $text = rtrim(mb_substr($text, 0, $limit)).$note;
        }

        return $text;
    }
}
