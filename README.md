# ExtensionLens

**Evidence-backed extension intelligence for Shopware.**

ExtensionLens helps developers and QA teams understand an unfamiliar extension through bounded static source analysis, evidence-backed findings, optional AI interpretation, and actionable manual QA recommendations. The product core is platform-neutral; Shopware 6 is its first platform adapter.

```sh
php bin/extension-lens analyze /path/to/plugin \
  --semantic=static \
  --qa=static \
  --format=markdown
```

This command runs locally and offline. It needs neither an AI provider nor a running Shopware installation. It does not execute the analyzed extension.

## What ExtensionLens helps with

An extension can contain service wiring, event subscribers, routes, configuration, migrations, data definitions, and lifecycle hooks spread across many files. ExtensionLens collects supported declarations, links findings to source evidence, and points reviewers toward areas to investigate manually.

It is intended for:

- Shopware developers exploring an extension they did not write.
- Technical leads reviewing integrations and declarations.
- QA engineers planning focused manual checks.
- Agencies maintaining unfamiliar client extensions.

## Supported capabilities

- Bounded indexing of local PHP, XML, JSON, YAML, JavaScript, TypeScript, and Twig files.
- PHP declaration and call extraction with source-linked evidence.
- Static Shopware plugin metadata, service declarations, subscribers, configuration access, routes, commands, scheduled tasks, migrations, supported DAL declarations, and lifecycle methods.
- Deterministic semantic grouping and explicit component relationships.
- Optional provider-assisted AI interpretation after explicit authorization.
- Evidence-backed manual QA recommendations.
- JSON reports and readable Markdown presentation.

Static records describe declarations visible in the selected source snapshot. Semantic observations group those records. AI output is provider-generated interpretation. QA items are recommendations for human review. These are separate kinds of information.

## Requirements

- PHP 8.4 or newer.
- PHP extension `ext-dom`.
- Composer 2.2 or newer.
- A local directory containing the extension source.

Shopware, a database, and target extension dependencies are not needed for analysis.

## Installation

### From a source checkout

```sh
git clone https://github.com/thenostromo/extension-lens.git
cd extension-lens
composer install --no-dev --prefer-dist
php bin/extension-lens analyze /path/to/plugin --help
```

The repository includes an executable Composer binary at `bin/extension-lens`. After Composer installation, it can also be called directly.

### As a Composer dependency

The package is prepared for Composer distribution. Until a public registry release is announced, install from the GitHub repository using a VCS repository entry in the consuming project's `composer.json`:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/thenostromo/extension-lens" }
  ],
  "require": {
    "thenostromo/extension-lens": "dev-main"
  }
}
```

Then run `composer install`. Composer exposes the executable as `vendor/bin/extension-lens` (or under the configured custom vendor directory). Registry installation instructions will be added only after package registration and version availability are confirmed.

## Quick Start

```sh
./bin/extension-lens analyze /path/to/plugin --semantic=static --qa=static --format=markdown
```

JSON is the default output. Useful alternatives:

```sh
# Static report, contract 4.0.0
./bin/extension-lens analyze /path/to/plugin

# Deterministic semantic report, contract 5.0.1
./bin/extension-lens analyze /path/to/plugin --semantic=static

# QA wrapper, contract 7.0.1
./bin/extension-lens analyze /path/to/plugin --qa=static

# Source-only analysis with no platform adapter
./bin/extension-lens analyze /path/to/plugin --platform=none --format=markdown
```

Run `./bin/extension-lens analyze --help` for all options. `--platform=auto` is the default; `--platform=shopware` requests the Shopware adapter and `--platform=none` disables platform analysis.

CLI exit codes are stable: `0` means useful analysis output was produced; `2` means invalid input; `3` means analysis was not performed or produced no useful result; `4` is reserved for a failure from an explicitly requested AI provider.

## Example output

The synthetic integration fixture demonstrates plugin metadata, declared routes, subscribers, services, configuration access, migrations, DAL declarations, lifecycle methods, unresolved declarations, and manual QA recommendations:

- [Complete static QA report (JSON)](docs/examples/report-v7.0.1-qa-static.json)
- [Readable static QA report (Markdown)](docs/examples/report-v7.0.1-qa-static.md)
- [Static semantic report (JSON)](docs/examples/report-v5.0.1-semantic.json)
- [Static semantic report (Markdown)](docs/examples/report-v5.0.1-markdown.md)
- [Mocked AI interpretation (JSON)](docs/examples/report-v6-ai-mocked.json)
- [Mocked AI interpretation (Markdown)](docs/examples/report-v6-ai-mocked.md)
- [Mocked AI plus QA example](docs/examples/report-v7.0.1-qa-ai-mocked.md)

The examples are generated from synthetic project material. The AI example is explicitly mocked; it is not a real provider response. In these reports, direct source facts are linked to evidence, deterministic semantic observations group supported facts, mocked AI text is interpretation, and QA records are manual recommendations.

### A short generated excerpt

The following lines are copied from a fresh CLI Markdown report for `fixtures/shopware/SyntheticIntegration` (not hand-authored findings):

```md
- **Platform detection:** CONFIRMED
- Route declaration `fixture.synthetic.item` at `/item` (GET) declared on `Fixture\SyntheticIntegration\Controller::show`. Scope: store\-api. [F011]
- Subscriber `Fixture\SyntheticIntegration\Subscriber\FixtureSubscriber` declares `fixture.synthetic.event` → `onFixtureEvent`. Registration evidence is static and does not establish runtime registration. [F015] [F016] [F026]
- **EVENT\_DRIVEN\_INTEGRATION: Event\-driven integration** — Declares event fixture\.synthetic\.event handled by Fixture\\SyntheticIntegration\\Subscriber\\FixtureSubscriber::onFixtureEvent\. [F015] [F016]
- Handler relationship: `Fixture\SyntheticIntegration\Scheduled\RebuildTask` → `Fixture\SyntheticIntegration\Scheduled\RebuildTaskHandler`::`run`. [F028] [F018]
  - **Suggested check:** After reviewing the handler and its side effects, send synthetic requests only to a path and HTTP method confirmed by the effective route registry; do not exercise the raw declared values as an effective endpoint\.
```

The synthetic fixture's Composer declaration is in [`composer.json`](https://github.com/thenostromo/extension-lens/blob/main/fixtures/shopware/SyntheticIntegration/composer.json#L2-L8), its event subscription is in [`FixtureSubscriber.php`](https://github.com/thenostromo/extension-lens/blob/main/fixtures/shopware/SyntheticIntegration/src/Subscriber/FixtureSubscriber.php#L7-L16), and the scheduled task/handler declarations are in [`RebuildTask.php`](https://github.com/thenostromo/extension-lens/blob/main/fixtures/shopware/SyntheticIntegration/src/Scheduled/RebuildTask.php#L9-L20) and [`RebuildTaskHandler.php`](https://github.com/thenostromo/extension-lens/blob/main/fixtures/shopware/SyntheticIntegration/src/Scheduled/RebuildTaskHandler.php#L7-L15). The `F...` labels resolve in the linked complete report's evidence appendix. The excerpt combines direct declarations, semantic relationships, and a manual QA recommendation; none asserts runtime behavior.

## AI privacy and authorization

AI interpretation is optional and is never enabled implicitly. A provider request requires `--semantic=ai`, an explicit model, `--allow-ai-transmission`, and credentials in `OPENAI_API_KEY`. Credentials must not be put in command arguments, reports, or source control. Both preview commands below are offline and require no credentials:

```sh
# Metadata-only context selection preview
./bin/extension-lens analyze /path/to/plugin \
  --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-preview

# Inspect the sanitized context payload locally (JSON only)
./bin/extension-lens analyze /path/to/plugin \
  --semantic=ai --ai-provider=openai --ai-model=your-model-name \
  --ai-preview --ai-preview-context --format=json
```

Detailed context preview is JSON-only and may contain selected source material even after heuristic redaction. Treat its output as sensitive: inspect locally, do not paste it into public issues, and do not commit it. The preview does not authorize or send a request.

Selected source context is bounded and heuristically redacted. Redaction cannot guarantee removal of every sensitive value. Provider-generated prose can itself quote sensitive content. Review the inspectable context before authorizing transmission of proprietary or customer source. AI interpretations may be incomplete or incorrect and do not establish runtime behavior. See [the AI report contract](docs/report-contract-v6.md) and [security policy](SECURITY.md).

## Report contracts

The CLI defaults to report contract 4.0.0. Opt-in static semantic output uses 5.0.1; AI mode uses 6.0.0; static QA wraps a supported upstream report in 7.0.1. Accepted contracts and schemas are versioned and immutable. Historical revisions remain available for reading; patch revisions use separate schema files. Read the [v4](docs/report-contract-v4.md), [v5.0.1](docs/report-contract-v5.0.1.md), [v6](docs/report-contract-v6.md), and [v7.0.1](docs/report-contract-v7.0.1.md) contract documentation.

## Known limitations

- Analysis covers a bounded, explicitly supported static subset. Dynamic or unsupported declarations remain unresolved or may not be represented.
- File, byte, fact, unresolved-record, platform, semantic, context, and QA output limits can produce partial reports. Read each report's coverage and limitations.
- A declared dependency or compatibility constraint is not a compatibility guarantee.
- Static declarations do not establish effective container configuration, runtime registration, route accessibility, event dispatch, task execution, or database state.
- Shopware-specific patterns outside the implemented subset, including broader Administration, Storefront, and Twig behavior, may not be analyzed.
- ExtensionLens is not a vulnerability scanner, does not replace PHPStan or Shopware validation tools, and does not run runtime tests.
- It does not reconstruct complete business logic or provide a proven upgrade-risk assessment.
- AI interpretation can be inaccurate and may incur provider charges when explicitly used.
- QA output is a set of manual recommendations. A person must review side effects and use an isolated test environment; recommendations are not completed tests.

## Development and contribution

See [contribution guidance](CONTRIBUTING.md), [architecture](docs/architecture.md), [CLI and report documentation](docs/), [current changelog](CHANGELOG.md), [archived engineering history](docs/development-history/pre-release-changelog.md), and [security policy](SECURITY.md). The project is MIT licensed; see [LICENSE](LICENSE).

Run the local checks with `composer test`, `composer analyse`, `composer style`, and `composer validate-schema`. The CI workflow also checks Composer metadata and advisories, PHP syntax, CLI binaries, and deterministic examples on PHP 8.4 and 8.5.
