<?php

namespace App\Services;

class BirdeyePayload
{
    public static function list(?array $payload, array $paths = [['data', 'items'], ['data', 'tokens'], ['data', 'list'], ['data']]): array
    {
        if (! $payload) {
            return [];
        }

        foreach ($paths as $path) {
            $value = self::path($payload, $path);
            if (is_array($value) && array_is_list($value)) {
                return array_values(array_filter($value, 'is_array'));
            }
        }

        return array_is_list($payload) ? array_values(array_filter($payload, 'is_array')) : [];
    }

    public static function record(?array $payload): array
    {
        if (! $payload) {
            return [];
        }

        $data = $payload['data'] ?? $payload;

        return is_array($data) && ! array_is_list($data) ? $data : $payload;
    }

    public static function path(array $payload, array $path): mixed
    {
        $cursor = $payload;
        foreach ($path as $segment) {
            if (! is_array($cursor) || ! array_key_exists($segment, $cursor)) {
                return null;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    public static function string(array $record, array $keys, ?string $fallback = null): ?string
    {
        foreach ($keys as $key) {
            $value = $record[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
            if (is_numeric($value)) {
                return (string) $value;
            }
        }

        return $fallback;
    }

    public static function number(array $record, array $keys): ?float
    {
        foreach ($keys as $key) {
            $value = $record[$key] ?? null;
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    public static function timestamp(array $record, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $record[$key] ?? null;
            if (is_numeric($value)) {
                $unix = (int) $value;

                return date('c', $unix > 10_000_000_000 ? (int) ($unix / 1000) : $unix);
            }
            if (is_string($value) && strtotime($value) !== false) {
                return date('c', strtotime($value));
            }
        }

        return null;
    }
}
