<?php
declare(strict_types=1);

/** Escapes a value for display in HTML (use it on EVERY value coming from the database or a form). */
if (!function_exists('e')) {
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
