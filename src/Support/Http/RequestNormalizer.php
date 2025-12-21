<?php

namespace ESolution\BCAPayment\Support\Http;

class RequestNormalizer
{
    public static function minifyJson($payload): string
    {
        if ($payload === null || $payload === '' || $payload === []) {
            return '';
        }

        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $payload = $decoded;
            } else {
                return trim($payload);
            }
        }

        return json_encode($payload, JSON_UNESCAPED_SLASHES);
    }

    public static function hashBody($payload): string
    {
        $minified = self::minifyJson($payload);

        return strtolower(hash('sha256', $minified));
    }

    public static function relativeUrl(string $path, array $query = []): string
    {
        $normalizedPath = '/' . ltrim($path, '/');

        if (empty($query)) {
            return $normalizedPath;
        }

        $pairs = [];
        ksort($query);

        foreach ($query as $key => $value) {
            $encodedKey = rawurlencode((string) $key);

            if (is_array($value)) {
                $sortedValues = $value;
                sort($sortedValues);
                foreach ($sortedValues as $single) {
                    $pairs[] = $encodedKey . '=' . rawurlencode((string) $single);
                }
                continue;
            }

            $pairs[] = $encodedKey . '=' . rawurlencode((string) $value);
        }

        return $normalizedPath . '?' . implode('&', $pairs);
    }
}
