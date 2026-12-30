<?php

namespace App\Domain\Flow\Services;

/**
 * Fills {{variables}} in a JSON template without letting their content alter its structure.
 */
class JsonTemplate
{
    private const STRING_OR_PLACEHOLDER = '/"(?:[^"\\\\]|\\\\.)*"|\{\{(\w+)\}\}/s';

    /**
     * A blank template is an empty payload.
     *
     * @param  callable(string): mixed  $resolve  Returns the variable's value, or null when unknown.
     * @return array<array-key, mixed>|null Null when the template is not a JSON object or array.
     */
    public function render(string $template, callable $resolve): ?array
    {
        if (trim($template) === '') {
            return [];
        }

        // Unquoted placeholders ({"total": {{count}}}) are not JSON until they have a value.
        $json = preg_replace_callback(
            self::STRING_OR_PLACEHOLDER,
            fn (array $match): string => isset($match[1]) ? $this->literal($match[0], $resolve($match[1])) : $this->fillString($match[0], $resolve),
            $template,
        );

        $decoded = is_string($json) ? json_decode($json, true) : null;

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @param  callable(string): mixed  $resolve
     * @return array<array-key, mixed>|null
     */
    public function renderArray(array $values, callable $resolve): ?array
    {
        $template = json_encode($values);

        return $template === false ? null : $this->render($template, $resolve);
    }

    /** @param  callable(string): mixed  $resolve */
    private function fillString(string $jsonString, callable $resolve): string
    {
        return (string) preg_replace_callback(
            '/\{\{(\w+)\}\}/',
            function (array $match) use ($resolve): string {
                $value = $resolve($match[1]);

                return $value === null ? $match[0] : substr($this->encode($this->text($value)), 1, -1);
            },
            $jsonString,
        );
    }

    private function literal(string $placeholder, mixed $value): string
    {
        if ($value === null) {
            return $this->encode($placeholder);
        }

        // Caller input arrives as text, so "3" keeps working as a number here.
        if (is_string($value) && preg_match('/^(?:-?(?:0|[1-9]\d*)(?:\.\d+)?|true|false|null)$/', $value) === 1) {
            return $value;
        }

        return $this->encode($value);
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : $this->encode($value);
    }

    private function encode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '""';
    }
}
