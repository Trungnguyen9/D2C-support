<?php

namespace App\Services\Knowledge;

class ChunkingService
{
    /**
     * Split content into retrieval-sized chunks (~700 chars).
     *
     * @return list<string>
     */
    public function chunk(string $content, int $maxLength = 700): array
    {
        $normalized = trim(preg_replace('/\r\n|\r/', "\n", $content) ?? $content);
        if ($normalized === '') {
            return [];
        }

        $paragraphs = preg_split("/\n{2,}/", $normalized) ?: [$normalized];
        $chunks = [];
        $buffer = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) > $maxLength) {
                if ($buffer !== '') {
                    $chunks[] = $buffer;
                    $buffer = '';
                }
                foreach (mb_str_split($paragraph, $maxLength) as $slice) {
                    $chunks[] = trim($slice);
                }
                continue;
            }

            $candidate = $buffer === '' ? $paragraph : ($buffer . "\n\n" . $paragraph);
            if (mb_strlen($candidate) > $maxLength) {
                $chunks[] = $buffer;
                $buffer = $paragraph;
            } else {
                $buffer = $candidate;
            }
        }

        if ($buffer !== '') {
            $chunks[] = $buffer;
        }

        return $chunks;
    }
}

