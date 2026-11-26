<?php
declare(strict_types=1);

/* Small helper functions used by the views of SafeSpace. */

function format_date(?string $date, bool $withTime = true): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', (int)strtotime($date));
}

/** "18.4 MB" */
function format_size(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int)round($bytes / 1024)) . ' KB';
}

/** Text length in characters (accents count as one). */
function text_length(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}
