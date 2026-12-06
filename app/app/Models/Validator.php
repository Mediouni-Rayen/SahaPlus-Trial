<?php
declare(strict_types=1);

/** Validation centralisée des données reçues des formulaires. */
final class Validator
{
    private array $errors = [];

    private static function textLength(string $value): int
    {
        $count = preg_match_all('/./us', $value, $matches);
        return $count === false ? strlen($value) : $count;
    }

    public static function normalize(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    public function required(string $field, mixed $value, string $label): self
    {
        if (!is_string($value) || trim($value) === '') {
            $this->errors[$field] = "$label est obligatoire.";
        }
        return $this;
    }

    public function oneOf(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            $this->errors[$field] = "$label sélectionné n’est pas valide.";
        }
        return $this;
    }

    public function name(string $field, string $value): self
    {
        $value = self::normalize($value);
        preg_match_all('/\p{L}/u', $value, $letters);
        if (self::textLength($value) < 2 || self::textLength($value) > 60 || count($letters[0] ?? []) < 2 ||
            !preg_match("/^(?=.*[\p{L}])[\p{L}\p{M}]+(?:[ '\x{2019}-][\p{L}\p{M}]+)*$/u", $value)) {
            $this->errors[$field] = 'Le nom doit contenir 2 à 60 caractères alphabétiques (lettres latines ou arabes, espaces, apostrophes et tirets).';
        }
        return $this;
    }

    public function phone(string $field, string $value): self
    {
        $digits = preg_replace('/[\s().-]+/', '', trim($value));
        $digits = preg_replace('/^(?:\+216|00216)/', '', (string) $digits);
        if (!preg_match('/^[0-9]{8}$/', (string) $digits) || !preg_match('/^[24579]/', (string) $digits)) {
            $this->errors[$field] = 'Saisissez un numéro tunisien valide de 8 chiffres, avec indicatif +216 facultatif.';
        }
        return $this;
    }

    public function email(string $field, string $value): self
    {
        if (strlen($value) > 120 || trim($value) !== $value || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Saisissez une adresse e-mail valide (120 caractères maximum).';
        }
        return $this;
    }

    public function contact(string $field, string $value): self
    {
        $value = trim($value);
        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return $this->email($field, $value);
        }
        return $this->phone($field, $value);
    }

    public function dateBetween(string $field, mixed $value, string $min, string $max): self
    {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $value < $min || $value > $max) {
            $this->errors[$field] = "Choisissez une date comprise entre le $min et le $max.";
        }
        return $this;
    }

    public function notClosedDay(string $field, string $value, array $closedDays = [0]): self
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date && in_array((int) $date->format('w'), $closedDays, true)) {
            $this->errors[$field] = 'Le centre est fermé ce jour-là. Choisissez un autre jour.';
        }
        return $this;
    }

    public function slotNotPast(string $field, string $date, string $slot): self
    {
        if ($date === date('Y-m-d') && preg_match('/^(\d{2}:\d{2})-/', $slot, $m) && $m[1] <= date('H:i')) {
            $this->errors[$field] = 'Ce créneau est déjà passé. Choisissez un horaire ultérieur.';
        }
        return $this;
    }

    public function integerBetween(string $field, mixed $value, int $min, int $max, string $label): self
    {
        $valid = is_scalar($value) && preg_match('/^-?\d+$/', (string) $value);
        $number = $valid ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($number === false || $number < $min || $number > $max) {
            $this->errors[$field] = "$label doit être un entier compris entre $min et $max.";
        }
        return $this;
    }

    public function decimalBetween(string $field, mixed $value, float $min, float $max, string $label): self
    {
        $number = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_FLOAT) : false;
        if ($number === false || $number < $min || $number > $max || (is_string($value) && !preg_match('/^-?\d+(?:\.\d{1,6})?$/', $value))) {
            $this->errors[$field] = "$label doit être compris entre $min et $max (6 décimales maximum).";
        }
        return $this;
    }

    public function trackingCode(string $field, mixed $value): self
    {
        $code = is_scalar($value) ? strtoupper(trim((string) $value)) : '';
        if (!preg_match('/^DON-[0-9A-F]{8}$/', $code)) {
            $this->errors[$field] = 'Le code doit respecter le format DON-XXXXXXXX.';
        }
        return $this;
    }

    public function length(string $field, string $value, int $max, string $label): self
    {
        if (self::textLength($value) > $max) {
            $this->errors[$field] = "$label ne doit pas dépasser $max caractères.";
        }
        return $this;
    }

    public function errors(): array { return $this->errors; }
    public function valid(): bool { return $this->errors === []; }
}
