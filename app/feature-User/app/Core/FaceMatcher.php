<?php
declare(strict_types=1);

/**
 * Face recognition – server side.
 * The browser (face-api.js) turns a face into a "descriptor": 128 numbers.
 * Two photos of the same person give descriptors that are close to each other.
 * We compare them with the euclidean distance: at most the threshold (config security.face_threshold) = same person.
 *
 * To avoid accepting a look-alike:
 *  - registration: several captures must be consistent with each other, their average is stored;
 *  - login: several captures are taken and EVERY one of them must match (one lucky frame is not enough).
 */
final class FaceMatcher
{
    /** Two captures of the same registration must be at most this far from their average (else: moved / other person). */
    private const ENROLL_SPREAD = 0.3;

    /** Parses and validates ONE descriptor (JSON string or array). @return list<float>|null */
    public static function parse(mixed $value): ?array
    {
        $values = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($values) || count($values) !== 128 || !array_is_list($values)) {
            return null;
        }
        $result = [];
        foreach ($values as $v) {
            if (!is_int($v) && !is_float($v)) {
                return null;
            }
            $f = (float)$v;
            if (!is_finite($f) || abs($f) > 1.0) {
                return null;
            }
            $result[] = $f;
        }
        return $result;
    }

    /**
     * Parses a JSON list of exactly $count descriptors (one per capture).
     * @return list<list<float>>|null
     */
    public static function parseMany(mixed $json, int $count): ?array
    {
        $list = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($list) || count($list) !== $count || !array_is_list($list)) {
            return null;
        }
        $result = [];
        foreach ($list as $item) {
            $descriptor = self::parse($item);
            if ($descriptor === null) {
                return null;
            }
            $result[] = $descriptor;
        }
        return $result;
    }

    /** @param list<float> $a @param list<float> $b */
    public static function distance(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $value) {
            $sum += ($value - $b[$i]) ** 2;
        }
        return sqrt($sum);
    }

    public static function threshold(): float
    {
        return (float)Config::get('security.face_threshold', 0.4);
    }

    /** @param list<float> $a @param list<float> $b */
    public static function isSamePerson(array $a, array $b): bool
    {
        return self::distance($a, $b) <= self::threshold();
    }

    /**
     * Login check: EVERY capture must be close to the registered face.
     * @param list<list<float>> $captures @param list<float> $stored
     */
    public static function allMatch(array $captures, array $stored): bool
    {
        foreach ($captures as $capture) {
            if (!self::isSamePerson($capture, $stored)) {
                return false;
            }
        }
        return $captures !== [];
    }

    /** @param list<list<float>> $descriptors @return list<float> */
    public static function average(array $descriptors): array
    {
        $average = array_fill(0, 128, 0.0);
        foreach ($descriptors as $descriptor) {
            foreach ($descriptor as $i => $value) {
                $average[$i] += $value / count($descriptors);
            }
        }
        return array_map(static fn (float $v): float => round($v, 6), $average);
    }

    /**
     * Registration check: the captures must all show the same, steady face.
     * @param list<list<float>> $captures
     */
    public static function isConsistent(array $captures): bool
    {
        $average = self::average($captures);
        foreach ($captures as $capture) {
            if (self::distance($capture, $average) > self::ENROLL_SPREAD) {
                return false;
            }
        }
        return true;
    }
}
