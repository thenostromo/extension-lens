# ExtensionLens

ExtensionLens is an open-source CLI foundation for investigating extension functionality. The first planned platform adapter is Shopware 6. The current version provides project structure and a versioned report envelope; it does not analyze source code.

## Requirements

- PHP 8.4 or newer
- Composer with Runtime API 2.2 or newer

## Install and run

```sh
composer install
php bin/extension-lens analyze path/to/extension
```

The command emits JSON with `analysis.status` set to `NOT_ANALYZED`. It records the target argument only. It does not read or execute target files.

Exit codes are part of the CLI contract:

| Code | Meaning |
| ---: | --- |
| `0` | Analysis completed and a useful report was produced. |
| `2` | Input is invalid, including an empty target. |
| `3` | Analysis was not performed or failed. The current foundation returns this for `NOT_ANALYZED`. |
| `4` | Reserved for an explicitly requested AI provider failure. |

## Development checks

```sh
composer test
composer analyse
composer style
composer validate-schema
```

CI also validates Composer metadata and advisories, lints PHP, and smoke-tests the binary from the repository and an installed temporary Composer project.

See [architecture](docs/architecture.md), [report contract](docs/report-contract-v1.md), and [ADRs](docs/adr/).

## Scope

EL-002 establishes the project foundation. Source scanning, AST inspection, Shopware-specific interpretation, evidence collection, AI integration, and QA scenario generation are future work. ExtensionLens complements code quality tools and does not replace them.

## License

MIT. See [LICENSE](LICENSE).
