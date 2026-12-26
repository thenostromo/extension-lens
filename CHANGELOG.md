# Changelog

## Unreleased

- EL-004A: add an opt-in Shopware static analyzer for Composer metadata, XML services, event subscriber declarations, and plugin configuration; add report contract 3.0.0 and platform selection CLI options.
- Preserve source-only contracts 1.0.0 and 2.0.0 unchanged.

All notable changes to ExtensionLens are documented here.

## Unreleased

- EL-003-FIX-001: harden PHP name resolution, bounded enumeration and AST report limits, local path handling, UTF-8 reporting, evidence links, status/coverage integrity, and CLI help.
- EL-003: add bounded local source indexing, PHP 5.x AST fact extraction, evidence validation, and report contract 2.0.0.
- Index XML, JSON, YAML, JavaScript, TypeScript, and Twig metadata without format-specific AST analysis.
- EL-002-FIX-001: define CLI exit codes, preserve raw JSON output, validate the report schema, and harden Composer binary loading.
- Add CI checks for Composer metadata and advisories, PHP syntax, schema validation, CLI smoke tests, and installed binary execution on PHP 8.4 and 8.5.
- Establish the Composer project, CLI shell, versioned JSON report envelope, synthetic Shopware fixture, quality tooling, and project documentation.
- Report source analysis as `NOT_ANALYZED`; no source inspection is implemented.
