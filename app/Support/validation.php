<?php
declare(strict_types=1);

class ValidationError extends RuntimeException {}
function input_text(array $data, string $key, int $max = 200, bool $required = true): string {
    if (isset($data[$key]) && !is_scalar($data[$key])) throw new ValidationError('Invalid ' . str_replace('_', ' ', $key) . '.');
    $value = trim((string)($data[$key] ?? ''));
    if (($required && $value === '') || mb_strlen($value) > $max) throw new ValidationError('Enter a valid ' . str_replace('_', ' ', $key) . " (up to $max characters).");
    return $value;
}

function input_int($value, int $min = 0, int $max = 1000000): int {
    if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < $min || (int)$value > $max) throw new ValidationError("Enter a whole number between $min and $max.");
    return (int)$value;
}

function input_money($value): int {
    if (!is_scalar($value) || !preg_match('/^\d+(?:\.\d{1,2})?$/D', (string)$value) || (float)$value > 1000000) throw new ValidationError('Enter an amount between 0 and 1,000,000 with no more than two decimal places.');
    return (int)round((float)$value * 100);
}

function require_role(?array $user, array $roles): void {
    if (!$user || !in_array($user['role'], $roles, true)) throw new ValidationError('Your account does not have permission to perform this action.');
}
