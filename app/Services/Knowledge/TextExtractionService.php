<?php

namespace App\Services\Knowledge;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class TextExtractionService
{
    public function extract(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $raw = @file_get_contents($file->getRealPath());

        if ($raw === false) {
            throw new RuntimeException('Unable to read uploaded document.');
        }

        return match ($extension) {
            'txt', 'md' => [
                'source_type' => $extension,
                'content' => $this->normalizeText($raw),
            ],
            'pdf' => [
                'source_type' => 'pdf',
                'content' => $this->extractBasicPdfText($raw),
            ],
            default => throw new RuntimeException("Unsupported file type: .{$extension}"),
        };
    }

    public function normalizeText(string $text): string
    {
        $clean = preg_replace('/\r\n|\r/', "\n", $text) ?? $text;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;

        return trim($clean);
    }

    private function extractBasicPdfText(string $binary): string
    {
        // Lightweight fallback PDF text extraction for simple uncompressed text streams
        if (preg_match_all('/\(([^()]{2,})\)/', $binary, $matches)) {
            $joined = implode(' ', $matches[1]);
            $normalized = $this->normalizeText($joined);
            if (mb_strlen($normalized) >= 10) {
                return $normalized;
            }
        }

        throw new RuntimeException('Could not extract readable text from this PDF. Please paste the text or upload a .txt/.md file.');
    }
}

