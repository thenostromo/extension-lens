# ExtensionLens

ExtensionLens is an open-source CLI tool for building a source index and extracting directly visible PHP structure from an extension. Shopware 6 is the first planned platform adapter; this release stage is platform-independent and contains no Shopware-specific detectors.

## Requirements

- PHP 8.4 or newer
- Composer with Runtime API 2.2 or newer

## Install and run

```sh
composer install
php bin/extension-lens analyze path/to/extension
```

The command scans a local directory without executing its code. PHP files are parsed with nikic/php-parser 5.x; supported XML, JSON, YAML, JavaScript, TypeScript, and Twig files are indexed. Shopware analysis reads indexed source snapshots and reports only supported static declarations. Select it with `--platform=auto` (default), force it with `--platform=shopware`, or skip platform interpretation with `--platform=none`. The report uses schema `3.0.0`; schemas `1.0.0` and `2.0.0` remain available unchanged.

```sh
./bin/extension-lens analyze ./plugin --platform=auto
./bin/extension-lens analyze ./plugin --platform=shopware
./bin/extension-lens analyze ./plugin --platform=none
```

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

CI also validates Composer metadata and advisories, lints PHP, and smoke-tests the binary from the repository and an installed temporary Composer project.

See [architecture](docs/architecture.md), the [report contract](docs/report-contract-v2.md), and [ADRs](docs/adr/).

## Scope

EL-003 provides a bounded local source index and direct PHP syntax facts with evidence links. It does not interpret business logic or provide Shopware-specific detection, AI analysis, or QA scenario generation. ExtensionLens complements code quality tools and does not replace them.

## License

MIT. See [LICENSE](LICENSE).
