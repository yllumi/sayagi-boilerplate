<?php

declare(strict_types=1);

namespace app\support;

/**
 * Minimal server-side validator (no webman/validation, no template engine).
 *
 * Rules: required, string, integer, numeric, boolean, email, array,
 * min:<n>, max:<n>, in:<a,b,c>, and confirmed.
 */
final class Validator
{
    /**
     * @param array<string,mixed> $input
     * @param array<string,string|list<string>> $rules
     * @param array<string,string> $labels
     * @return array{data: array<string,mixed>, errors: array<string,list<string>>}
     */
    public static function check(array $input, array $rules, array $labels = []): array
    {
        $data = [];
        $errors = [];

        foreach ($rules as $field => $ruleDefinition) {
            $fieldRules = is_array($ruleDefinition)
                ? $ruleDefinition
                : explode('|', (string) $ruleDefinition);

            $label = $labels[$field] ?? self::label($field);
            $value = $input[$field] ?? null;
            $required = in_array('required', $fieldRules, true);
            $numericField = in_array('integer', $fieldRules, true)
                || in_array('numeric', $fieldRules, true);

            if ($value === null || $value === '') {
                if ($required) {
                    $errors[$field][] = $label . ' wajib diisi.';
                }

                continue;
            }

            foreach ($fieldRules as $rule) {
                $rule = trim($rule);

                if ($rule === '' || $rule === 'required') {
                    continue;
                }

                [$name, $parameter] = array_pad(explode(':', $rule, 2), 2, null);
                $message = self::apply($name, $parameter, $value, $input, $field, $label, $numericField);

                if ($message !== null) {
                    $errors[$field][] = $message;
                    break;
                }

                $value = self::cast($name, $value);
            }

            if (!isset($errors[$field])) {
                $data[$field] = $value;
            }
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /**
     * @param array<string,mixed> $input
     */
    private static function apply(
        string $name,
        ?string $parameter,
        mixed $value,
        array $input,
        string $field,
        string $label,
        bool $numericField = false,
    ): ?string {
        return match ($name) {
            'string' => is_string($value) ? null : $label . ' harus berupa teks.',
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? null
                : $label . ' harus berupa bilangan bulat.',
            'numeric' => is_numeric($value) ? null : $label . ' harus berupa angka.',
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) !== null
                ? null
                : $label . ' harus berupa boolean.',
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                ? null
                : $label . ' harus berupa alamat email yang valid.',
            'array' => is_array($value) ? null : $label . ' harus berupa array.',
            'min' => self::compare($value, (float) $parameter, true, $label, $numericField),
            'max' => self::compare($value, (float) $parameter, false, $label, $numericField),
            'in' => in_array((string) $value, array_map('trim', explode(',', (string) $parameter)), true)
                ? null
                : $label . ' harus salah satu dari: ' . (string) $parameter . '.',
            'confirmed' => ($input[$field . '_confirmation'] ?? null) === $value
                ? null
                : $label . ' tidak sama dengan konfirmasinya.',
            default => null,
        };
    }

    private static function compare(
        mixed $value,
        float $limit,
        bool $isMin,
        string $label,
        bool $numericField = false,
    ): ?string {
        if ($numericField) {
            $valid = $isMin ? (float) $value >= $limit : (float) $value <= $limit;
        } elseif (is_array($value)) {
            $valid = $isMin ? count($value) >= $limit : count($value) <= $limit;
        } else {
            $length = mb_strlen((string) $value);
            $valid = $isMin ? $length >= $limit : $length <= $limit;
        }

        if ($valid) {
            return null;
        }

        return $isMin
            ? $label . ' minimal ' . self::number($limit) . '.'
            : $label . ' maksimal ' . self::number($limit) . '.';
    }

    private static function cast(string $rule, mixed $value): mixed
    {
        return match ($rule) {
            'integer' => (int) $value,
            'numeric' => (float) $value,
            'boolean' => (bool) filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            default => $value,
        };
    }

    private static function label(string $field): string
    {
        return ucfirst(str_replace(['_', '.'], ' ', $field));
    }

    private static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
