<?php

declare(strict_types=1);

namespace ExtensionLens\Source;

enum SourceFileType: string
{
    case Php = 'PHP';
    case Xml = 'XML';
    case Json = 'JSON';
    case Yaml = 'YAML';
    case JavaScript = 'JAVASCRIPT';
    case TypeScript = 'TYPESCRIPT';
    case Twig = 'TWIG';

    public static function fromPath(string $path): ?self
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'php', 'phtml' => self::Php,
            'xml' => self::Xml,
            'json' => self::Json,
            'yaml', 'yml' => self::Yaml,
            'js', 'jsx', 'mjs', 'cjs' => self::JavaScript,
            'ts', 'tsx' => self::TypeScript,
            'twig' => self::Twig,
            default => null,
        };
    }
}
