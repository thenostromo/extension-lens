# ExtensionLens

ExtensionLens is an open-source CLI tool for building a source index and extracting directly visible PHP and platform declarations from an extension. Its core is platform-independent; the first adapter statically inspects Shopware 6 plugin conventions.

## Requirements

- PHP 8.4 or newer
- Composer with Runtime API 2.2 or newer

## Install and run

```sh
composer install
php bin/extension-lens analyze path/to/extension
```

The command scans a local directory without executing its code. PHP files are parsed with nikic/php-parser 5.x; supported XML, JSON, YAML, JavaScript, TypeScript, and Twig files are indexed. Shopware analysis reads the same indexed byte snapshots and reports only evidence-backed static declarations. Accepted report contract 4.0.0 covers XML, YAML, and PHP service declarations, event subscribers, plugin configuration, literal SystemConfigService keys, routes, commands, scheduled task declarations and handler links, migration metadata, a supported DAL subset, and plugin lifecycle overrides. Scheduled-task handler records report the declared `run()` method when present; other method names are not inferred. `--platform=auto` selects Shopware analysis from explicit platform indicators, `--platform=shopware` forces it, and `--platform=none` emits source-only data. Contract/schema 4.0.0 remains the default. Historical contracts and schemas 1.0.0–7.0.0 remain byte-for-byte frozen; active patch revisions 5.0.1 and 7.0.1 are separate files and IDs.

Contract 4.0.0 represents the implemented static subset. Findings do not establish effective container configuration, runtime route availability, command execution, scheduled-task dispatch, migration execution, database state, or complete DAL schemas. See [the report contract](docs/report-contract-v4.md) for precise record shapes and limits.

Deterministic semantic observations are opt-in with `--semantic=static`; the default remains report contract 4.0.0. Contract 5.0.1 groups existing evidence-backed declarations into capability categories and explicit relationships without executing code, rescanning files, or using AI. Its initial categories cover event-driven integrations, HTTP entry points, CLI commands, scheduled processing, configuration access, migrations, DAL integration, lifecycle hooks, and service decoration. Contract 5.0.1 is the active static semantic revision and corrects a conditional-schema defect in frozen 5.0.0 without changing its intended meaning. Contract 6.0.0 adds an accepted, frozen, opt-in AI interpretation path that requires explicit transmission authorization. Default and static semantic analysis remain offline.

```sh
./bin/extension-lens analyze ./plugin --platform=auto
./bin/extension-lens analyze ./plugin --platform=shopware
./bin/extension-lens analyze ./plugin --platform=none
./bin/extension-lens analyze ./plugin --semantic=static
./bin/extension-lens analyze ./plugin --format=markdown
./bin/extension-lens analyze ./plugin --semantic=static --format=markdown
./bin/extension-lens analyze ./plugin --platform=none --format=markdown
./bin/extension-lens analyze ./plugin --qa=static
./bin/extension-lens analyze ./plugin --qa=static --format=markdown
./bin/extension-lens analyze ./plugin --semantic=static --qa=static --format=markdown
./bin/extension-lens analyze ./plugin --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-context=facts-only --ai-preview
./bin/extension-lens analyze ./plugin --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-context=selected-source --ai-preview --format=markdown
./bin/extension-lens analyze ./plugin --semantic=ai --ai-provider=openai --ai-model=your-model-name --ai-context=selected-source --allow-ai-transmission --format=markdown
```

JSON remains the default. Markdown presents validated v4/v5.0.1 data and, when explicitly requested with AI mode, validated v6 interpretation data. It is not a new JSON contract. AI Markdown uses the existing authorized request path and never creates another request. Metadata-only `--ai-preview --format=markdown` remains offline; detailed `--ai-preview-context --format=markdown` is rejected because payload excerpts are JSON-only. The renderer does not directly output context payloads or source excerpt bodies. Provider-generated prose may quote sensitive values, and Markdown escaping does not redact them; Markdown output is not a general-purpose secret scanner. See [the presentation ADR](docs/adr/0013-report-presentation-boundary.md), [the mocked v6 example](docs/examples/report-v6-ai-mocked.md), and [the v4 fixture example](docs/examples/report-v4-markdown.md).

AI transmission is opt-in and requires `--allow-ai-transmission` plus `OPENAI_API_KEY`. `--ai-preview` shows metadata only; add `--ai-preview-context` to inspect the exact sanitized provider context without credentials or network access. Review detailed preview output before sending proprietary source. AI output is an interpretation and may be incorrect; see [report contract 6.0.0](docs/report-contract-v6.md) for context selection and privacy limits.

`--qa=static` emits the active report contract 7.0.1 wrapper. It adds deterministic manual recommendations based only on validated declarations and evidence; it does not execute checks or claim verified results. When output is bounded, recommendations are selected round-robin across eligible categories in a documented stable order, then rendered grouped by category; this is not risk ranking. Detailed AI context preview cannot be combined with QA. Static QA can compose with explicit AI analysis or metadata-only offline preview while preserving their upstream statuses; QA generation does not make additional provider requests. See [contract 7.0.1](docs/report-contract-v7.0.1.md), the [QA selection policy](docs/qa-scenario-selection.md), the [7.0.0 historical contract](docs/report-contract-v7.md), and the [synthetic 7.0.1 QA example](docs/examples/report-v7.0.1-qa-static.md).

Scanner exclusions, limits, coverage, and the precise report fields are documented in [report contract v2](docs/report-contract-v2.md) and [report contract v3](docs/report-contract-v3.md). Version 3 documents platform detection, plugin metadata, XML service/configuration declarations, subscriber registrations, evidence, and unresolved static constructs.

Exit codes are part of the CLI contract:

| Code | Meaning |
| ---: | --- |
| `0` | Analysis completed and a useful report was produced. |
| `2` | Input is invalid, including an empty target. |
| `3` | No useful source result was produced or analysis failed, including `NOT_ANALYZED`. |
| `4` | Reserved for an explicitly requested AI provider failure. |

## Development checks

```sh
composer test
composer analyse
composer style
composer validate-schema
```

The schema check requires Python 3 and the development tool `jsonschema==4.23.0` (installed in CI). It validates active schema documents against Draft 2020-12 and checks references using local files only.

CI also validates Composer metadata and advisories, lints PHP, verifies committed Markdown examples byte-for-byte against fresh CLI output, and smoke-tests the binary from the repository and an installed temporary Composer project.

See [architecture](docs/architecture.md), the [report contract](docs/report-contract-v2.md), and [ADRs](docs/adr/).

## Scope

EL-004B reports a bounded static subset of XML, YAML, and PHP service configuration plus routes, commands, scheduled tasks, migrations, DAL declarations, and plugin lifecycle overrides. It does not execute target code, instantiate a container, prove runtime registration or compatibility, infer effective configuration values, or interpret business logic. Accepted EL-005B adds opt-in AI interpretation; it does not verify runtime behavior or generate QA scenarios. ExtensionLens complements code quality tools and does not replace them.

## License

MIT. See [LICENSE](LICENSE).

