<?php
/**
 * Small helpers shared by the forms of the module (Back Office and Front Office).
 * Included by the form partials; the closures read $values and $errors of the including view.
 *
 * @var array<string, mixed>  $values  values to show in the fields
 * @var array<string, string> $errors  error message by field (from PHP validation)
 */
$value = fn (string $field): string => e((string)($values[$field] ?? ''));
$invalid = fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
// Error area of a field: filled by PHP after submission, or by assets/js/forms.js before it.
$feedback = fn (string $field): string => '<div class="invalid-feedback' . (isset($errors[$field]) ? ' d-block' : '')
    . '" data-error-for="' . e($field) . '" id="' . e($field) . '-error">' . e($errors[$field] ?? '') . '</div>';
