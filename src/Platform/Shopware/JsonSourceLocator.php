<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

/** Locates a property by its structural JSON path instead of matching a repeated key globally. */
final class JsonSourceLocator
{
    public function propertyLine(string $json, string ...$path): int
    {
        if ($path === []) {
            return 1;
        }
        $offset = 0;
        $line = $this->find($json, $offset, array_values($path), 0);

        return $line ?? 1;
    }

    /** @param list<string> $path */
    private function find(string $json, int &$offset, array $path, int $depth): ?int
    {
        if ($path === []) {
            return null;
        }
        $this->space($json, $offset);
        if (($json[$offset] ?? '') !== '{' || $depth > 32) {
            return null;
        }
        ++$offset;
        $this->space($json, $offset);
        while (($json[$offset] ?? '') !== '}' && isset($json[$offset])) {
            if ($json[$offset] !== '"') {
                return null;
            }
            $keyOffset = $offset;
            $key = $this->readString($json, $offset);
            $this->space($json, $offset);
            if (($json[$offset] ?? '') !== ':') {
                return null;
            }
            ++$offset;
            $this->space($json, $offset);
            if ($key === $path[0]) {
                if (count($path) === 1) {
                    return substr_count(substr($json, 0, $keyOffset), "\n") + 1;
                }
                $nestedOffset = $offset;
                $line = $this->find($json, $nestedOffset, array_slice($path, 1), $depth + 1);
                if ($line !== null) {
                    return $line;
                }
            }
            $this->skipValue($json, $offset);
            $this->space($json, $offset);
            if (($json[$offset] ?? '') === ',') {
                ++$offset;
                $this->space($json, $offset);
            } else {
                break;
            }
        }

        return null;
    }

    private function readString(string $json, int &$offset): ?string
    {
        $start = $offset++;
        $escaped = false;
        while (isset($json[$offset])) {
            $char = $json[$offset++];
            if ($char === '"' && !$escaped) {
                try {
                    $value = json_decode(substr($json, $start, $offset - $start), true, 16, JSON_THROW_ON_ERROR);

                    return is_string($value) ? $value : null;
                } catch (\JsonException) {
                    return null;
                }
            }
            if ($char === '\\' && !$escaped) {
                $escaped = true;
            } else {
                $escaped = false;
            }
        }

        return null;
    }

    private function skipValue(string $json, int &$offset): void
    {
        $this->space($json, $offset);
        $first = $json[$offset] ?? '';
        if ($first === '"') {
            $this->readString($json, $offset);

            return;
        }
        if ($first === '{' || $first === '[') {
            $stack = [$first === '{' ? '}' : ']'];
            ++$offset;
            while ($stack !== [] && isset($json[$offset])) {
                $this->space($json, $offset);
                $char = $json[$offset] ?? '';
                if ($char === '"') {
                    $this->readString($json, $offset);
                    continue;
                }
                if ($char === '{' || $char === '[') {
                    $stack[] = $char === '{' ? '}' : ']';
                    ++$offset;
                    continue;
                }
                if ($char === '}' || $char === ']') {
                    array_pop($stack);
                }
                ++$offset;
            }

            return;
        }
        while (isset($json[$offset]) && !str_contains(",}] \t\r\n", $json[$offset])) {
            ++$offset;
        }
    }

    private function space(string $json, int &$offset): void
    {
        while (isset($json[$offset]) && str_contains(" \t\r\n", $json[$offset])) {
            ++$offset;
        }
    }
}
