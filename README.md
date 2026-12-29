# ExtensionLens

[![Latest Stable Version](https://img.shields.io/packagist/v/thenostromo/extension-lens?label=stable)](https://packagist.org/packages/thenostromo/extension-lens)
[![Total Downloads](https://img.shields.io/packagist/dt/thenostromo/extension-lens)](https://packagist.org/packages/thenostromo/extension-lens)
[![CI Status](https://img.shields.io/github/actions/workflow/status/thenostromo/extension-lens/ci.yml?branch=main&label=CI)](https://github.com/thenostromo/extension-lens/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/thenostromo/extension-lens)](https://packagist.org/packages/thenostromo/extension-lens)
[![MIT License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

**Evidence-backed extension intelligence for Shopware.**

ExtensionLens is an offline-first CLI that helps Shopware developers, QA engineers, technical leads, and agencies understand unfamiliar extensions. It statically indexes supported source files, extracts declarations with source evidence, groups them into deterministic observations, and recommends areas for manual review. Shopware 6 is the first adapter; the product core is platform-neutral.

It addresses a practical gap: service wiring, routes, subscribers, configuration, migrations, data definitions, and lifecycle hooks can be spread across a codebase. ExtensionLens provides a bounded map of supported declarations and points reviewers to their source locations. It complements tools such as PHPStan and Shopware validation; it does not replace them.

## Quick Start

Requirements: PHP 8.4+, the DOM extension, and Composer 2.2+.

1. Install ExtensionLens in your project:

~~~sh
composer require thenostromo/extension-lens
~~~

2. Choose a local Shopware extension directory. For example, set PLUGIN_DIR to its path:

~~~sh
PLUGIN_DIR=/path/to/plugin
~~~

3. Generate a compact, evidence-backed Markdown report:

~~~sh
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static --qa=static --format=markdown --view=summary > extension-lens-summary.md
~~~

4. Save the structured JSON report when you need the full supported record inventory:

~~~sh
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static --qa=static --format=json > extension-lens-report.json
~~~

Open extension-lens-summary.md to review the overview, declared integrations, coverage, evidence references, and proposed manual checks. JSON remains the CLI default. The static workflow works offline and does not require Shopware to be running, an AI provider, or installation of the target extension's dependencies. ExtensionLens does not execute target code.

To pin the current release explicitly:

~~~sh
composer require thenostromo/extension-lens:0.2.0
~~~

## GitHub Source Checkout

Use a source checkout when contributing or when you prefer to run the repository directly:

~~~sh
git clone --branch v0.2.0 https://github.com/thenostromo/extension-lens.git
cd extension-lens
composer install --no-dev --prefer-dist
php bin/extension-lens --version
php bin/extension-lens analyze /path/to/plugin --semantic=static --qa=static --format=markdown --view=summary
~~~

Contributors can run composer install without --no-dev to install development tools. Packagist remains the recommended installation path for ordinary project use.

## What ExtensionLens reports

- A bounded index of local PHP, XML, JSON, YAML, JavaScript, TypeScript, and Twig files.
- PHP declarations and supported Shopware metadata, services, subscribers, routes, commands, scheduled tasks, configuration accesses, migrations, DAL declarations, and lifecycle methods.
- Direct source facts linked to relative paths and line ranges.
- Deterministic semantic observations and explicitly established component relationships.
- Manual QA recommendations based on validated declarations.
- Optional AI interpretation only when the user explicitly authorizes transmission.

These record types remain distinct. A direct fact records a source declaration. A deterministic observation groups validated facts. An AI observation is provider-generated interpretation. A QA item is a recommendation, not a completed test.

## Practical Use Cases

### Extension onboarding
Map the supported declarations in an unfamiliar extension before taking over maintenance. Follow evidence references to the original files and identify areas that need deeper review.

### Technical review
Review declared Shopware integration points such as services and decorators, event subscriptions, routes, configuration accesses, migrations, and DAL declarations.

### QA planning
Use evidence-backed recommendations to plan focused manual checks in a disposable or staging installation with synthetic data. Review handlers and side effects before exercising operations.

### Agency maintenance
Create a repeatable first-pass technical overview of customer extensions without installing their dependencies or running their code.

### AI-assisted understanding
Optionally ask a supported provider to interpret validated facts and selected sanitized excerpts. Transmission requires explicit authorization. Review the context preview first; redaction is heuristic and cannot guarantee removal of every sensitive value.

## CLI Modes

~~~sh
# Default static report, contract 4.0.0
vendor/bin/extension-lens analyze "$PLUGIN_DIR"

# Deterministic semantic report, contract 5.0.1
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static

# Static semantic and QA report, contract 7.0.1
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static --qa=static

# Detailed Markdown or compact summary
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static --qa=static --format=markdown
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=static --qa=static --format=markdown --view=summary

# Source-only mode, without the Shopware adapter
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --platform=none
~~~

For all options, run vendor/bin/extension-lens analyze --help. The default Markdown view is detail. The summary view groups findings and manual checks while retaining references and accounting for presentation omissions.

## CLI Demonstration

The linked terminal excerpt was captured from an actual ExtensionLens 0.2.0 run against the repository's synthetic Shopware fixture. It contains no customer source or runtime claims. The full generated Summary Markdown, including its Evidence appendix and F/Q alias mappings, is also available.

- [CLI demonstration excerpt](docs/examples/cli-summary-demo.md)
- [Full reproducible synthetic Summary Markdown](docs/examples/report-summary-synthetic.md)

## Real-World Examples

These examples were generated from pinned source snapshots during the documented static evaluations. Every target report was partial; this is not runtime verification.

| Extension | Detailed Markdown | Summary Markdown | Example |
| --- | ---: | ---: | --- |
| OpenBlogware 5.5.0 | 1,300 lines | 301 lines | [Summary](docs/examples/report-summary-openblogware-5.5.0.md) |
| FroshPlatformTemplateMail 4.0.0 | 449 lines | 160 lines | [Summary](docs/examples/report-summary-frosh-platform-template-mail-4.0.0.md) |
| SwagMigrationAssistant 20.0.0 | 1,532 lines | 274 lines | [Summary](docs/examples/report-summary-swag-migration-assistant-20.0.0.md) |

See the [functional summary validation](docs/validation/EL-012-functional-summary-validation.md) for revisions, source scope, counts, limitations, and evaluation methodology. Compact synthetic reports are available as [JSON](docs/examples/report-v7.0.1-qa-static.json) and [detailed Markdown](docs/examples/report-v7.0.1-qa-static.md). Third-party reports are represented by reviewed compact summaries rather than published raw report dumps.

## AI Privacy and Authorization

AI is optional and is never enabled implicitly. A provider request requires AI mode, a selected provider and model, an explicit allow-transmission flag, and credentials supplied through OPENAI_API_KEY. Credentials must not be put in command arguments, reports, or source control.

Metadata-only and detailed offline previews are available without credentials or a provider request:

~~~sh
# Metadata-only selection preview
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-preview

# Detailed sanitized context preview (JSON only; may contain sensitive source material)
vendor/bin/extension-lens analyze "$PLUGIN_DIR" --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-context=selected-source --ai-preview --ai-preview-context --format=json
~~~

Detailed previews can include selected source excerpts after heuristic redaction. Treat them as sensitive, inspect them locally, and do not commit or post them publicly. Provider-generated text can also contain sensitive strings. Redaction is not guaranteed. AI interpretations may be incomplete or incorrect and do not prove runtime behavior.

AI request timeouts and safe opt-in diagnostics are supported. The timeout defaults to 30 seconds and accepts 1–180 seconds. Diagnostics go to stderr and can show effective request settings, provider status, available token counts, elapsed time, and safe failure codes; they do not add fields to frozen report contracts. The stream transport fallback applies per-operation timeouts and may exceed the requested wall-clock duration. Larger request limits do not guarantee an exact provider cost or a complete response. ExtensionLens does not retry failed requests automatically.

## Report Contracts

- 4.0.0: default static platform analysis.
- 5.0.1: deterministic semantic analysis.
- 6.0.0: explicitly authorized AI interpretation.
- 7.0.1: static QA recommendation wrapper.

The accepted contracts and schemas are versioned and immutable. Historical revisions remain readable. See the [v4](docs/report-contract-v4.md), [v5.0.1](docs/report-contract-v5.0.1.md), [v6](docs/report-contract-v6.md), and [v7.0.1](docs/report-contract-v7.0.1.md) documentation.

## Limitations

- Analysis covers a bounded static subset. Unsupported and dynamic declarations may remain unresolved or may not be represented.
- File, byte, fact, unresolved-record, platform, semantic, context, and QA limits can produce partial reports. Review coverage and limitations in each report.
- A declared dependency or compatibility constraint is not a compatibility guarantee.
- Static declarations do not establish effective container configuration, route accessibility, event dispatch, task execution, database state, or runtime side effects.
- Shopware patterns outside the implemented subset, including broader Administration, Storefront, and Twig behavior, may not be analyzed. An unlisted area is not proof that the extension has no such behavior.
- ExtensionLens is not a vulnerability scanner, runtime profiler, automated test runner, or replacement for PHPStan and Shopware validation tools.
- It does not reconstruct all business logic or provide a proven upgrade-risk assessment.
- QA recommendations require human review and safe test environments; they are not executed tests.

## Development and Contribution

Read [contribution guidance](CONTRIBUTING.md), [architecture](docs/architecture.md), [CLI and report documentation](docs/), [changelog](CHANGELOG.md), [security policy](SECURITY.md), and the [MIT license](LICENSE).

The v0.2.0 [GitHub Release](https://github.com/thenostromo/extension-lens/releases/tag/v0.2.0) is published. The package is available from [Packagist](https://packagist.org/packages/thenostromo/extension-lens).
