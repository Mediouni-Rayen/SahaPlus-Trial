<?php
declare(strict_types=1);

if (!function_exists('e')) {
    /** Escape a value before printing it in HTML (short for htmlspecialchars). */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/** Length of a text in characters (accents count as one character). */
function text_length(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}

/** Converts a display name (e.g. "Joints & Muscles") into a URL-safe slug ("joints-muscles"). */
function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}
