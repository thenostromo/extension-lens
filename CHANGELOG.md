# Changelog

## 0.2.0

- Add an opt-in compact Markdown summary that groups evidence-backed Shopware declarations and manual QA recommendations while preserving references to the original records.
- Surface important declared integrations in the functional overview and keep QA, upstream analysis, and presentation coverage statuses distinct.
- Improve grouped QA wording, migration and DAL field evidence references, and appendix readability.
- Add configurable AI request timeouts and opt-in stderr diagnostics for effective request settings, provider status, available token usage, elapsed time, and safe failure codes.
- Verify production-only Composer archive installation and summary-mode execution in CI on PHP 8.4 and 8.5.

## 0.1.0 — 2026-12-28

The first public release provides offline, evidence-backed static analysis for local extensions, with Shopware 6 as the first platform adapter.

- Index supported source files and extract a bounded PHP and Shopware static subset without executing target code.
- Report plugin metadata, services, routes, subscribers, commands, scheduled tasks, configuration access, migrations, supported DAL declarations, and lifecycle methods with source evidence.
- Add deterministic semantic capability observations and explicit component relationships.
- Provide opt-in, explicitly authorized AI interpretation with offline previews and selected-context boundaries.
- Generate deterministic manual QA recommendations from validated reports.
- Emit versioned JSON contracts and readable Markdown reports; JSON remains the default.
- Include synthetic fixtures, reproducible examples, and CI quality checks on PHP 8.4 and 8.5.

Known limitations are documented in the [v0.1.0 release notes](docs/releases/v0.1.0.md). Detailed engineering history is preserved in the [pre-release development changelog](docs/development-history/pre-release-changelog.md), accepted ADRs, report contract documents, and validation reports.
