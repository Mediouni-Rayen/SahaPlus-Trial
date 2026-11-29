<?php
declare(strict_types=1);

/**
 * Server-side input validation (the JavaScript checks can be bypassed, these cannot).
 *
 *   $v = new Validator($_POST);
 *   $v->required('email')->email('email');
 *   if ($v->fails()) { ... $v->errors() ... }
 */
final class Validator
{
    public const BLOOD_TYPES = ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'];
    public const ROLES = ['patient', 'therapist', 'admin'];
    public const STATUSES = ['pending', 'active', 'blocked'];

    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private array $data) {}

    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;   // keep the first error of each field
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->add($field, "$label is required.");
        }
        return $this;
    }

    /** Letters (any language), spaces, apostrophes and hyphens – 2 to 50 characters. */
    public function name(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && !preg_match("/^[\p{L}][\p{L}' -]{1,49}$/u", $v)) {
            $this->add($field, "$label must contain 2 to 50 letters (spaces, ' and - allowed).");
        }
        return $this;
    }

    public function email(string $field): self
    {
        $v = $this->value($field);
        if ($v !== '' && (strlen($v) > 190 || filter_var($v, FILTER_VALIDATE_EMAIL) === false)) {
            $this->add($field, 'Enter a valid e-mail address (e.g. name@example.com).');
        }
        return $this;
    }

    /** Tunisian mobile number: 8 digits starting with 2, 4, 5 or 9 (with or without +216). */
    public function phone(string $field): self
    {
        $v = $this->value($field);
        if ($v !== '' && self::normalizePhone($v) === null) {
            $this->add($field, 'Enter a Tunisian mobile number: 8 digits starting with 2, 4, 5 or 9 (e.g. 20 123 456).');
        }
        return $this;
    }

    /** At least 8 characters with a lowercase, an uppercase, a digit and a symbol. */
    public function strongPassword(string $field): self
    {
        $v = (string)($this->data[$field] ?? '');
        if ($v === '') {
            return $this;
        }
        $problems = [];
        if (strlen($v) < 8) { $problems[] = '8 characters'; }
        if (strlen($v) > 72) { $this->add($field, 'The password must not exceed 72 characters.'); return $this; }
        if (!preg_match('/[a-z]/', $v)) { $problems[] = 'a lowercase letter'; }
        if (!preg_match('/[A-Z]/', $v)) { $problems[] = 'an uppercase letter'; }
        if (!preg_match('/\d/', $v)) { $problems[] = 'a digit'; }
        if (!preg_match('/[^A-Za-z0-9]/', $v)) { $problems[] = 'a symbol'; }
        if ($problems) {
            $this->add($field, 'The password needs at least ' . implode(', ', $problems) . '.');
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $message): self
    {
        if ((string)($this->data[$field] ?? '') !== (string)($this->data[$otherField] ?? '')) {
            $this->add($field, $message);
        }
        return $this;
    }

    /** @param list<string> $allowed */
    public function in(string $field, array $allowed, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->add($field, "Choose a valid $label.");
        }
        return $this;
    }

    /** Date in Y-m-d format, in the past, person between 1 and 120 years old. */
    public function birthDate(string $field): self
    {
        $v = $this->value($field);
        if ($v === '') {
            return $this;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$date || $date->format('Y-m-d') !== $v) {
            $this->add($field, 'Enter a valid date.');
            return $this;
        }
        $age = (new DateTime('today'))->diff($date)->y;
        if ($date > new DateTime('today') || $age > 120) {
            $this->add($field, 'Enter a realistic birth date.');
        } elseif ($age < 13) {
            $this->add($field, 'You must be at least 13 years old.');
        }
        return $this;
    }

    /** 6-digit verification code. */
    public function code(string $field): self
    {
        if (!preg_match('/^\d{6}$/', $this->value($field))) {
            $this->add($field, 'The code has exactly 6 digits.');
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->add($field, $message);
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** "20 123 456", "+216 20123456", "0021620123456" -> "+21620123456"; invalid -> null */
    public static function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/[\s.\-()]/', '', trim($raw));
        $digits = preg_replace('/^(\+216|00216)/', '', (string)$digits);
        return preg_match('/^[2459]\d{7}$/', (string)$digits) ? '+216' . $digits : null;
    }
}
