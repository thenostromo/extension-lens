<?php

declare(strict_types=1);

namespace ExtensionLens\Platform\Shopware;

/** Locates the last decoded JSON property value by structural path, including multiline ranges. */
final class JsonSourceLocator
{
    /** @return ?array{start_line: int, end_line: int} */
    public function propertyRange(string $json, string ...$path): ?array
    {
        if ($path === []) {
            return null;
        }
        $offset = 0;

        return $this->find($json, $offset, array_values($path), 0);
    }

    /** @param list<string> $path
     *  @return ?array{start_line: int, end_line: int}
     */
    private function find(string $json, int &$offset, array $path, int $depth): ?array
    {
        if ($path === [] || $depth > 32) {
            return null;
        }
        $this->space($json, $offset);
        if (($json[$offset] ?? '') !== '{') {
            return null;
        }
        ++$offset;
        $matchStart = null;
        $matchValueStart = null;
        $matchEnd = null;
        $this->space($json, $offset);
        while (($json[$offset] ?? '') !== '}' && isset($json[$offset])) {
            if ($json[$offset] !== '"') {
                return null;
            }
            $propertyStart = $offset;
            $key = $this->readString($json, $offset);
            $this->space($json, $offset);
            if (($json[$offset] ?? '') !== ':') {
                return null;
            }
            ++$offset;
            $this->space($json, $offset);
            $valueStart = $offset;
            $this->skipValue($json, $offset);
            $valueEnd = $offset;
            if ($key === $path[0]) {
                $matchStart = $propertyStart;
                $matchValueStart = $valueStart;
                $matchEnd = $valueEnd;
            }
            $this->space($json, $offset);
            if (($json[$offset] ?? '') === ',') {
                ++$offset;
                $this->space($json, $offset);
            } else {
                break;
            }
        }
        if ($matchStart === null) {
            return null;
        }
        if (count($path) > 1) {
            $nestedOffset = $matchValueStart;

            return $this->find($json, $nestedOffset, array_slice($path, 1), $depth + 1);
        }

        return [
            'start_line' => substr_count(substr($json, 0, $matchStart), "\n") + 1,
            'end_line' => substr_count(substr($json, 0, $matchEnd), "\n") + 1,
        ];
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
                } elseif ($char === '{' || $char === '[') {
                    $stack[] = $char === '{' ? '}' : ']';
                    ++$offset;
                } elseif ($char === '}' || $char === ']') {
                    array_pop($stack);
                    ++$offset;
                } else {
                    ++$offset;
                }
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
