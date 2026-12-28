# Changelog

## 0.1.0 — Unreleased

The first release candidate of ExtensionLens provides offline, evidence-backed static analysis for local extensions, with Shopware 6 as the first platform adapter.

- Add configurable AI request timeouts and opt-in, stderr-only execution diagnostics without changing report contracts.

- Index supported source files and extract a bounded PHP and Shopware static subset without executing target code.
- Report plugin metadata, services, routes, subscribers, commands, scheduled tasks, configuration access, migrations, supported DAL declarations, and lifecycle methods with source evidence.
- Add deterministic semantic capability observations and explicit component relationships.
- Provide opt-in, explicitly authorized AI interpretation with offline previews and selected-context boundaries.
- Generate deterministic manual QA recommendations from validated reports.
- Emit versioned JSON contracts and readable Markdown reports; JSON remains the default.
- Include synthetic fixtures, reproducible examples, and CI quality checks on PHP 8.4 and 8.5.

Known limitations and publication status are documented in [the v0.1.0 release notes](docs/releases/v0.1.0.md). The release-readiness checklist is maintained in the GitHub repository during preparation and is not included in Composer archives.

## Development history

Detailed engineering history is preserved in the [pre-release development changelog](docs/development-history/pre-release-changelog.md), accepted architecture decision records, report contract documentation, and validation reports. The frozen report contracts and schemas are not modified by release documentation work.
