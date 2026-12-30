<?php

declare(strict_types=1);

namespace Core;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Checks input against rules such as "required|email|max:255".
 * Use the array form when a rule contains "|", for example a regex.
 * Gives one plain-English message per field.
 */
final class Validator
{
    private const MESSAGES = [
        'required' => 'Please enter your :attribute.',
        'accepted' => 'Please tick the box to agree to :attribute.',
        'string' => 'The :attribute must be text.',
        'email' => 'Please enter a valid email address.',
        'url' => 'Please enter a full web address starting with http:// or https://.',
        'integer' => 'The :attribute must be a whole number.',
        'numeric' => 'The :attribute must be a number.',
        'boolean' => 'The :attribute must be yes or no.',
        'array' => 'The :attribute is not valid.',
        'min.string' => 'The :attribute must be at least :param characters.',
        'max.string' => 'The :attribute must be no more than :param characters.',
        'min.numeric' => 'The :attribute must be at least :param.',
        'max.numeric' => 'The :attribute must be no more than :param.',
        'min.array' => 'Please choose at least :param :attribute.',
        'max.array' => 'Please choose no more than :param :attribute.',
        'in' => 'Please choose a valid :attribute.',
        'each_in' => 'Please choose from the options listed for :attribute.',
        'date' => 'Please enter a valid date for :attribute.',
        'datetime' => 'Please enter a valid date and time for :attribute.',
        'slug' => 'The :attribute may only use lower-case letters, numbers and hyphens.',
        'regex' => 'The :attribute format is not valid.',
        'confirmed' => 'The :attribute confirmation does not match.',
    ];

    private const BOOLEANS = [true, false, 0, 1, '0', '1', 'true', 'false', 'on', 'off', 'yes', 'no'];

    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $validated = [];

    /**
     * @param array<string, mixed>                $data
     * @param array<string, string|list<string>> $rules
     * @param array<string, string>               $messages Custom messages keyed "field.rule".
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        private readonly array $messages = [],
    ) {
        $this->run();
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function fails(): bool
    {
        return ! $this->passes();
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Only the fields that have rules, with text trimmed.
     *
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        return $this->validated;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $fieldRules) {
            $fieldRules = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '' || $value === []) {
                if (in_array('required', $fieldRules, true) || in_array('accepted', $fieldRules, true)) {
                    $rule = in_array('required', $fieldRules, true) ? 'required' : 'accepted';
                    $this->errors[$field] = $this->message($field, $rule);
                } else {
                    $this->validated[$field] = null;
                }
                continue;
            }

            $isNumeric = in_array('integer', $fieldRules, true) || in_array('numeric', $fieldRules, true);

            foreach ($fieldRules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name === 'required' || $name === 'nullable') {
                    continue;
                }

                if (! $this->check($name, $param, $field, $value, $isNumeric)) {
                    $key = in_array($name, ['min', 'max'], true)
                        ? $name . '.' . (is_array($value) ? 'array' : ($isNumeric ? 'numeric' : 'string'))
                        : $name;
                    $this->errors[$field] = $this->message($field, $key, (string) $param);
                    continue 2;
                }
            }

            $this->validated[$field] = $value;
        }
    }

    private function check(string $rule, ?string $param, string $field, mixed $value, bool $isNumeric): bool
    {
        return match ($rule) {
            'accepted' => in_array($value, [true, 1, '1', 'on', 'yes', 'true'], true),
            'string' => is_string($value),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => is_string($value)
                && filter_var($value, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true),
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'numeric' => is_numeric($value),
            'boolean' => in_array($value, self::BOOLEANS, true),
            'array' => is_array($value),
            'min' => $this->size($value, $isNumeric) >= (float) $param,
            'max' => $this->size($value, $isNumeric) <= (float) $param,
            'in' => is_scalar($value) && in_array((string) $value, explode(',', (string) $param), true),
            'each_in' => is_array($value) && array_diff(array_map('strval', $value), explode(',', (string) $param)) === [],
            'date' => is_string($value) && $this->isDate($value),
            'datetime' => is_string($value) && self::parseDateTime($value) !== null,
            'slug' => is_string($value) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) === 1,
            'regex' => is_string($value) && preg_match((string) $param, $value) === 1,
            'confirmed' => ($this->data[$field . '_confirmation'] ?? null) === $value,
            default => throw new InvalidArgumentException("Unknown validation rule [{$rule}]."),
        };
    }

    private function size(mixed $value, bool $isNumeric): float
    {
        if (is_array($value)) {
            return count($value);
        }
        if ($isNumeric && is_numeric($value)) {
            return (float) $value;
        }

        return mb_strlen((string) $value);
    }

    /**
     * A date and time as a browser sends it (2027-12-18T15:00) or as stored (2027-12-18 15:00:00),
     * returned in the stored form, or null.
     */
    public static function parseDateTime(string $value): ?string
    {
        foreach (['!Y-m-d\TH:i', '!Y-m-d\TH:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format(substr($format, 1)) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }

    private function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function message(string $field, string $rule, string $param = ''): string
    {
        $baseRule = explode('.', $rule)[0];
        $template = $this->messages[$field . '.' . $baseRule] ?? self::MESSAGES[$rule];

        return str_replace(
            [':attribute', ':param'],
            [str_replace('_', ' ', $field), $param],
            $template,
        );
    }
}
