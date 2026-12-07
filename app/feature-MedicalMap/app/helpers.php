<?php
declare(strict_types=1);

/**
 * True for a Tunisian phone number: 8 digits, optionally preceded by +216.
 * Accepted examples: "71 234 567", "71234567", "+216 71 234 567".
 */
function is_tunisian_phone(string $phone): bool
{
    return preg_match('/^(\+216[ ]?)?\d{2}[ ]?\d{3}[ ]?\d{3}$/', $phone) === 1;
}

/** Length of a text in characters (accents count as one character). */
function text_length(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}

/** A business rule value from config/rules.php, e.g. rule('max_pending_proposals'). */
function rule(string $key): int|float
{
    static $rules = null;
    $rules ??= require __DIR__ . '/../config/rules.php';
    return $rules[$key];
}

/** "1.2 km" or "350 m". */
function format_distance(float $km): string
{
    return $km < 1 ? (int)round($km * 1000) . ' m' : number_format($km, 1) . ' km';
}

/** Settings of the small "click to place" map of the facility forms (Back Office and Front Office). */
function location_picker_config(): array
{
    $mapConfig = require __DIR__ . '/../config/map.php';
    $centers = [];
    foreach (Governorate::names() as $name) {
        $centers[$name] = Governorate::center($name);
    }
    return [
        'bounds' => $mapConfig['bounds'],
        'provider' => $mapConfig['providers']['streets'],   // street map: easier to place a building
        'centers' => $centers,
    ];
}
