<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * Normalizes UTF-8 input into WinAnsiEncoding bytes, escapes PDF literal string delimiters,
 * and wraps lines deterministically for Standard-14 Type1 fonts.
 */
final class TextEncoder
{
    public function normalize(mixed $value): string
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        } elseif (is_bool($value)) {
            $value = $value ? 'Yes' : 'No';
        } elseif ($value === null) {
            $value = '';
        }

        $clean = strip_tags((string) $value);
        $clean = (string) preg_replace('/[\r\n\t]+/u', ' ', $clean);
        $clean = (string) preg_replace('/\s{2,}/u', ' ', $clean);

        return trim($clean);
    }

    /**
     * Transliterate UTF-8 text into single-byte Windows-1252 (WinAnsiEncoding)
     * and strip non-printable ASCII control bytes.
     */
    public function toWinAnsi(string $utf8Text): string
    {
        $normalized = $this->normalize($utf8Text);
        if ($normalized === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
            if ($converted !== false && $converted !== '') {
                return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $converted);
            }
        }

        $ascii = (string) preg_replace('/[^\x20-\x7E]/', '?', $normalized);
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $ascii);
    }

    /**
     * Escape backslash and parentheses inside PDF literal text strings "(...)".
     */
    public function escapeLiteral(string $winAnsiBytes): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $winAnsiBytes);
    }

    /**
     * Wrap text at word boundaries, hard-splitting single tokens longer than $maxChars.
     *
     * @return list<string>
     */
    public function wrap(string $text, int $maxChars = 90): array
    {
        $maxChars = max(8, $maxChars);
        $trimmed = trim($text);
        if ($trimmed === '') {
            return [''];
        }

        $words = preg_split('/\s+/u', $trimmed) ?: [$trimmed];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $wordLen = function_exists('mb_strlen') ? mb_strlen($word, 'UTF-8') : strlen($word);

            if ($current === '') {
                if ($wordLen <= $maxChars) {
                    $current = $word;
                    continue;
                }
                $chunks = $this->splitToken($word, $maxChars);
                $current = (string) array_pop($chunks);
                foreach ($chunks as $chunk) {
                    $lines[] = $chunk;
                }
                continue;
            }

            $candidate = $current . ' ' . $word;
            $candLen = function_exists('mb_strlen') ? mb_strlen($candidate, 'UTF-8') : strlen($candidate);
            if ($candLen <= $maxChars) {
                $current = $candidate;
                continue;
            }

            $lines[] = $current;
            if ($wordLen <= $maxChars) {
                $current = $word;
                continue;
            }

            $chunks = $this->splitToken($word, $maxChars);
            $current = (string) array_pop($chunks);
            foreach ($chunks as $chunk) {
                $lines[] = $chunk;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines !== [] ? $lines : [''];
    }

    /**
     * @return list<string>
     */
    private function splitToken(string $token, int $chunkSize): array
    {
        if (function_exists('mb_str_split')) {
            $chars = mb_str_split($token, $chunkSize, 'UTF-8');
            return $chars !== [] ? $chars : [$token];
        }

        return str_split($token, $chunkSize);
    }
}
