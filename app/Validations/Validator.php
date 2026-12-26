<?php

declare(strict_types=1);

namespace App\Validations;

use App\Exceptions\ValidationException;

class Validator
{
    public function validate(
        array $data,
        array $rules,
        array $messages = [],
        array $attributes = []
    ): array {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $fieldRules) {
            $fieldRules = is_string($fieldRules)
                ? explode('|', $fieldRules)
                : $fieldRules;

            foreach ($this->expandField($data, (string) $field) as $path) {
                $exists = $this->dataExists($data, $path);
                $value = $exists ? $this->dataGet($data, $path) : null;

                if (in_array('sometimes', $fieldRules, true) && !$exists) {
                    continue;
                }

                $fieldErrors = $this->validateField(
                    $path, $value, $exists, $fieldRules, $data, $messages, $attributes
                );

                if ($fieldErrors !== []) {
                    $errors[$path] = $fieldErrors;
                } elseif ($exists) {
                    $this->dataSet($validated, $path, $value);
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException(
                'Validation failed for this request',
                422,
                $errors
            );
        }

        return $validated;
    }

    private function validateField(
        string $field,
        mixed $value,
        bool $exists,
        array $rules,
        array $data,
        array $messages,
        array $attributes
    ): array {
        $errors = [];
        $bail = in_array('bail', $rules, true);
        $nullable = in_array('nullable', $rules, true);

        foreach ($rules as $rule) {
            if (in_array($rule, ['sometimes', 'bail', 'nullable'], true)) {
                continue;
            }

            [$name, $param] = array_pad(explode(':', (string) $rule, 2), 2, null);
            $params = $param === null ? [] : explode(',', $param);

            // Presence rules run even when value missing
            if ($name === 'required') {
                if (!$exists || $value === null || $value === '' ||
                    (is_string($value) && trim($value) === '') ||
                    (is_array($value) && $value === [])) {
                    $errors[] = $this->message($field, $name, $messages, $attributes, 'The :attribute field is required');
                }
                continue;
            }

            if ($name === 'present') {
                if (!$exists) {
                    $errors[] = $this->message($field, $name, $messages, $attributes, 'The :attribute field must be present');
                }
                continue;
            }

            if ($name === 'filled') {
                if ($exists && ($value === null || $value === '')) {
                    $errors[] = $this->message($field, $name, $messages, $attributes, 'The :attribute field must have a value');
                }
                continue;
            }

            if ($name === 'prohibited') {
                if ($exists && $value !== null && $value !== '') {
                    $errors[] = $this->message($field, $name, $messages, $attributes, 'The :attribute field is prohibited');
                }
                continue;
            }

            if (str_starts_with($name, 'required_')) {
                if ($this->requiredConditionMet($name, $params, $data) &&
                    (!$exists || $value === null || $value === '')) {
                    $errors[] = $this->message($field, $name, $messages, $attributes, 'The :attribute field is required');
                }
                continue;
            }

            // All other rules skip missing or nullable null values
            if (!$exists || ($value === null && $nullable)) {
                continue;
            }
            if ($value === null) {
                continue;
            }

            $failed = match ($name) {
                'string' => !is_string($value),
                'integer' => filter_var($value, FILTER_VALIDATE_INT) === false,
                'numeric', 'number' => !is_numeric($value),
                'boolean' => !in_array($value, [true, false, 0, 1, '0', '1'], true),
                'array' => !is_array($value),
                'email' => !is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false,
                'url' => !is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false,
                'uuid' => !is_string($value) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value),
                'json' => !is_string($value) || json_decode($value) === null && json_last_error() !== JSON_ERROR_NONE,
                'alpha' => !is_string($value) || !ctype_alpha($value),
                'alpha_num' => !is_string($value) || !ctype_alnum($value),
                'alpha_dash' => !is_string($value) || !preg_match('/^[a-zA-Z0-9_-]+$/', $value),
                'date' => strtotime((string) $value) === false,
                'file' => !is_array($value) || !isset($value['tmp_name']),
                'image' => !$this->isImage($value),
                'min' => $this->size($value, $rules) < (float) $params[0],
                'max' => $this->size($value, $rules) > (float) $params[0],
                'between' => $this->size($value, $rules) < (float) $params[0]
                    || $this->size($value, $rules) > (float) $params[1],
                'size' => $this->size($value, $rules) != (float) $params[0],
                'digits' => !ctype_digit((string) $value) || strlen((string) $value) !== (int) $params[0],
                'digits_between' => !ctype_digit((string) $value)
                    || strlen((string) $value) < (int) $params[0]
                    || strlen((string) $value) > (int) $params[1],
                'in' => !in_array((string) $value, $params, true),
                'not_in' => in_array((string) $value, $params, true),
                'regex' => !is_string($value) || !preg_match($param, $value),
                'starts_with' => !is_string($value) || !str_starts_with($value, $params[0]),
                'ends_with' => !is_string($value) || !str_ends_with($value, $params[0]),
                'same' => $value !== $this->dataGet($data, $params[0]),
                'different' => $value === $this->dataGet($data, $params[0]),
                'confirmed' => $value !== ($data[$field . '_confirmation'] ?? null),
                'gt' => !is_numeric($value) || $value <= $this->compareValue($params[0], $data),
                'gte' => !is_numeric($value) || $value < $this->compareValue($params[0], $data),
                'lt' => !is_numeric($value) || $value >= $this->compareValue($params[0], $data),
                'lte' => !is_numeric($value) || $value > $this->compareValue($params[0], $data),
                'after' => strtotime((string) $value) <= strtotime($this->dateParam($params[0], $data)),
                'after_or_equal' => strtotime((string) $value) < strtotime($this->dateParam($params[0], $data)),
                'before' => strtotime((string) $value) >= strtotime($this->dateParam($params[0], $data)),
                'before_or_equal' => strtotime((string) $value) > strtotime($this->dateParam($params[0], $data)),
                'date_format' => \DateTime::createFromFormat($param, (string) $value) === false,
                'mimes' => !$this->hasMime($value, $params),
                'mimetypes' => !$this->hasMimeType($value, $params),
                default => throw new \InvalidArgumentException("Unknown validation rule: {$name}"),
            };

            if ($failed) {

                $errors[] = $this->message(
                    $field, $name, $messages, $attributes,
                    $this->defaultMessage($name),
                    $params
                );
                
                if ($bail) {
                    break;
                }
            }
        }

        return $errors;
    }

    private function size(
        mixed $value, 
        array $rules
    ): float {

        if (is_array($value) && isset($value['size']) && isset($value['tmp_name'])) {
            return $value['size'] / 1024; // file kilobytes
        }
        if (is_array($value)) {
            return count($value);
        }
        if (is_numeric($value) && (in_array('numeric', $rules, true)
            || in_array('integer', $rules, true) || in_array('number', $rules, true))) {
            return (float) $value;
        }
        return mb_strlen((string) $value);
    }

    private function requiredConditionMet(
        string $name, 
        array $params, 
        array $data
    ): bool {

        return match ($name) {
            'required_if' => (string) $this->dataGet($data, $params[0]) === ($params[1] ?? ''),
            'required_unless' => (string) $this->dataGet($data, $params[0]) !== ($params[1] ?? ''),
            'required_with' => $this->dataExists($data, $params[0])
                && $this->dataGet($data, $params[0]) !== null
                && $this->dataGet($data, $params[0]) !== '',
            'required_without' => !$this->dataExists($data, $params[0])
                || $this->dataGet($data, $params[0]) === null
                || $this->dataGet($data, $params[0]) === '',
            default => false,
        };
    }

    private function compareValue(
        string $param, 
        array $data
    ): float {

        return is_numeric($param) ? (float) $param : (float) $this->dataGet($data, $param);
    }

    private function dateParam(
        string $param, 
        array $data
    ): string {

        $other = $this->dataGet($data, $param);
        return is_string($other) ? $other : $param;
    }

    private function isImage(
        mixed $value
    ): bool {

        return is_array($value)
            && isset($value['tmp_name'])
            && str_starts_with((string) ($value['type'] ?? ''), 'image/');
    }

    private function hasMime(
        mixed $value, 
        array $params
    ): bool {

        if (!is_array($value) || !isset($value['name'])) {
            return false;
        }

        $ext = strtolower(pathinfo($value['name'], PATHINFO_EXTENSION));

        return in_array($ext === 'jpeg' ? 'jpg' : $ext, $params, true)
            || in_array($ext, $params, true);
    }

    private function hasMimeType(
        mixed $value, 
        array $params
    ): bool {

        return is_array($value) && in_array($value['type'] ?? '', $params, true);
    }

    private function message(
        string $field,
        string $rule,
        array $messages,
        array $attributes,
        string $default,
        array $params = []
    ): string {

        $template = $messages["{$field}.{$rule}"] ?? $messages[$rule] ?? $default;
        $attribute = $attributes[$field] ?? str_replace(['_', '.'], ' ', $field);

        return str_replace(
            [':attribute', ':min', ':max', ':size', ':value', ':other', ':date', ':format'],
            [$attribute, $params[0] ?? '', $params[1] ?? $params[0] ?? '',
             $params[0] ?? '', implode(', ', $params), $params[0] ?? '',
             $params[0] ?? '', $params[0] ?? ''],
            $template
        );
    }

    private function defaultMessage(
        string $rule
    ): string {

        return match ($rule) {
            'string' => 'The :attribute must be a string',
            'integer' => 'The :attribute must be an integer',
            'numeric', 'number' => 'The :attribute must be a number',
            'boolean' => 'The :attribute must be true or false',
            'array' => 'The :attribute must be an array',
            'email' => 'The :attribute must be a valid email address',
            'url' => 'The :attribute must be a valid URL',
            'uuid' => 'The :attribute must be a valid UUID',
            'date' => 'The :attribute must be a valid date',
            'min' => 'The :attribute must be at least :min',
            'max' => 'The :attribute must not exceed :max',
            'between' => 'The :attribute must be between :min and :max',
            'size' => 'The :attribute must be :size',
            'in' => 'The :attribute must be one of: :value',
            'not_in' => 'The :attribute must not be one of: :value',
            'same' => 'The :attribute must match :other',
            'different' => 'The :attribute must be different from :other',
            'confirmed' => 'The :attribute confirmation does not match',
            'after' => 'The :attribute must be after :date',
            'before' => 'The :attribute must be before :date',
            'regex' => 'The :attribute format is invalid',
            'file' => 'The :attribute must be a file',
            'image' => 'The :attribute must be an image',
            'mimes' => 'The :attribute must be a file of type: :value',
            default => 'The :attribute is invalid',
        };
    }

    // Nested and wildcard field support: items.*.price
    private function expandField(
        array $data, 
        string $field
    ): array {

        if (!str_contains($field, '*')) {
            return [$field];
        }

        $paths = [''];
        foreach (explode('.', $field) as $segment) {
            $next = [];
            foreach ($paths as $path) {
                if ($segment === '*') {
                    $items = $path === '' ? $data : $this->dataGet($data, $path);
                    foreach (is_array($items) ? array_keys($items) : [] as $key) {
                        $next[] = $path === '' ? (string) $key : "{$path}.{$key}";
                    }
                } else {
                    $next[] = $path === '' ? $segment : "{$path}.{$segment}";
                }
            }
            $paths = $next;
        }
        
        return $paths;
    }

    private function dataExists(
        array $data, 
        string $path
    ): bool {

        foreach (explode('.', $path) as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return false;
            }
            $data = $data[$segment];
        }

        return true;
    }

    private function dataGet(
        array $data, 
        string $path
    ): mixed {

        foreach (explode('.', $path) as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return null;
            }
            $data = $data[$segment];
        }

        return $data;
    }

    private function dataSet(
        array &$data, 
        string $path, 
        mixed $value
    ): void {

        $segments = explode('.', $path);
        $last = array_pop($segments);

        foreach ($segments as $segment) {
            $data[$segment] ??= [];
            $data = &$data[$segment];
        }

        $data[$last] = $value;
    }
}