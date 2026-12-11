<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $fieldRules = is_array($ruleSet) ? $ruleSet : explode('|', (string) $ruleSet);

            foreach ($fieldRules as $rule) {
                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name === 'required' && ($value === null || trim((string) $value) === '')) {
                    $errors[$field][] = 'This field is required.';
                }

                if ($value === null || trim((string) $value) === '') {
                    continue;
                }

                if ($name === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[$field][] = 'Please enter a valid email address.';
                }

                if ($name === 'min' && mb_strlen((string) $value) < (int) $parameter) {
                    $errors[$field][] = 'Must be at least ' . (int) $parameter . ' characters.';
                }

                if ($name === 'numeric' && !is_numeric($value)) {
                    $errors[$field][] = 'Must be a number.';
                }

                if ($name === 'date' && strtotime((string) $value) === false) {
                    $errors[$field][] = 'Please enter a valid date.';
                }

                if ($name === 'in') {
                    $allowed = array_map('trim', explode(',', (string) $parameter));

                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field][] = 'Selected value is invalid.';
                    }
                }

                if ($name === 'same' && (string) $value !== (string) ($data[$parameter] ?? '')) {
                    $errors[$field][] = 'This field must match ' . $parameter . '.';
                }
            }
        }

        return $errors;
    }
}
