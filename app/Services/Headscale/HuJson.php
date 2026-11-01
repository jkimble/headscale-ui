<?php

namespace App\Services\Headscale;

use JsonException;

/**
 * Reads HuJSON, the JSON superset headscale uses for policies, which allows
 * comments and trailing commas.
 */
class HuJson
{
    /**
     * Decode a HuJSON document into an array.
     *
     * @return array<array-key, mixed>
     *
     * @throws JsonException
     */
    public static function decode(string $source): array
    {
        $decoded = json_decode(self::toJson($source), true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new JsonException('Expected a JSON object.');
        }

        return $decoded;
    }

    /**
     * Remove comments and trailing commas, leaving string contents untouched.
     */
    public static function toJson(string $source): string
    {
        $json = '';
        $length = strlen($source);
        $inString = false;

        for ($position = 0; $position < $length; $position++) {
            $character = $source[$position];
            $next = $source[$position + 1] ?? '';

            if ($inString) {
                $json .= $character;

                if ($character === '\\') {
                    $json .= $next;
                    $position++;
                } elseif ($character === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($character === '/' && $next === '/') {
                $lineEnd = strpos($source, "\n", $position);
                $position = $lineEnd === false ? $length : $lineEnd - 1;

                continue;
            }

            if ($character === '/' && $next === '*') {
                $commentEnd = strpos($source, '*/', $position + 2);
                $position = $commentEnd === false ? $length : $commentEnd + 1;

                continue;
            }

            if ($character === '}' || $character === ']') {
                $json = (string) preg_replace('/,\s*$/', '', $json);
            }

            $inString = $character === '"';
            $json .= $character;
        }

        return $json;
    }
}
