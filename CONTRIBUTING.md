# Contributing

Thanks for contributing to ExtensionLens. Discuss substantial scope changes before implementation and keep pull requests focused.

## Local setup

Use PHP 8.4+ and Composer, then run `composer install`.

For distribution-sensitive changes, also verify a clean production-only installation (`composer install --no-dev --prefer-dist`), the Composer-installed executable, and the package archive contents. Never include local `.env` files, credentials, caches, or temporary validation material in a commit or distribution artifact.

## Changes

- Follow PSR-12 and the configured PHP-CS-Fixer rules.
- Add PHPDoc when it explains an architectural contract, a non-obvious invariant, complex behavior, a caller-relevant exception, or a security boundary. Do not duplicate native types or narrate obvious method behavior.
- Keep PHPDoc PHPStan-compatible. Annotate collection element types and meaningful array shapes; use `@phpstan-type` / `@phpstan-import-type` for complex shapes shared across APIs. Ensure annotations match actual runtime behavior.
- Document public API preconditions, result semantics, and exceptions where callers cannot infer them from native types. State security limits precisely and avoid implying atomic filesystem isolation.
- Add or update PHPUnit tests for functional changes.
- Keep the platform-neutral core independent of Shopware APIs.
- Put platform-specific interpretation in an adapter under `src/Platform/`; consume scanner snapshots and link every reported fact to source evidence.
- Treat PHP and YAML service configuration as unsupported unless a task explicitly enables a safe static subset. Never evaluate service configuration.
- Never execute code from an analyzed extension.
- Document architectural decisions as ADRs in `docs/adr/`.
- Treat historical contracts and schemas 1.0.0–7.0.0 as immutable. A compatibility correction requires a new exact patch revision with a distinct schema file and unique `$id`; preserve every historical file byte-for-byte and document known defects explicitly.
- AI requests must be explicitly authorized; keep previews offline, validate provider output and evidence references, and use only fake providers or mocked transport in tests. Never call paid provider APIs from CI.
- QA recommendations are deterministic manual review suggestions, not executed tests or verified behavior. Validate every direct fact/evidence reference and unresolved-record locator; preserve the complete upstream report and keep AI interpretation separate.
- Use Conventional Commit messages, such as `feat(cli): add report command`.
- Run `composer test`, `composer analyse`, and `composer style` before opening a pull request.
- Keep public release preparation separate from publication. Do not create a release tag, upload release artifacts, or claim registry availability without explicit owner approval and verification.

Do not add AI processing that transmits source without a clear, explicit user authorization design.

