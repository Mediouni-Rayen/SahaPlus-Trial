<?php
declare(strict_types=1);

final class Validator
{
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if (!is_string($value) || trim($value) === '') {
            $this->errors[$field] = "$label est obligatoire.";
        }
        return $this;
    }

    public function oneOf(string $field, mixed $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "$label n’est pas valide.";
        }
        return $this;
    }

    public function dateNotPast(string $field, mixed $value): self
    {
        $date = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $value < date('Y-m-d')) {
            $this->errors[$field] = 'Choisissez une date valide, aujourd’hui ou ultérieure.';
        }
        return $this;
    }

    public function length(string $field, string $value, int $max, string $label): self
    {
        if (mb_strlen($value) > $max) $this->errors[$field] = "$label ne doit pas dépasser $max caractères.";
        return $this;
    }

    public function contact(string $field, string $value): self
    {
        $email = filter_var($value, FILTER_VALIDATE_EMAIL);
        $phone = preg_match('/^\+?[0-9\s().-]{8,20}$/', $value);
        if (!$email && !$phone) $this->errors[$field] = 'Saisissez un e-mail ou un numéro de téléphone valide.';
        return $this;
    }

    public function name(string $field, string $value): self
    {
        if (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M}\s'’-]{1,118}$/u", $value)) {
            $this->errors[$field] = 'Le nom doit contenir entre 2 et 120 lettres.';
        }
        return $this;
    }

    public function errors(): array { return $this->errors; }
    public function valid(): bool { return $this->errors === []; }
}
