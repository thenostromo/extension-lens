# EL-008 Release Readiness — v0.1.0

**Assessment: PUBLISHED AND VERIFIED.** ExtensionLens v0.1.0 is published from the approved immutable commit. Packagist registration remains out of scope.

## Completed or locally verifiable

- PR #14 acceptance baseline was `6a37da64d953ac3a31b13c862f2a2ba30736f37d`; merge commit: `1b414704a58cd1e8a342bbf39612b621a83b164c`.
- PR #14 CI passed on PHP 8.4 and 8.5: [run 133](https://github.com/thenostromo/extension-lens/actions/runs/52244302188).
- Post-merge CI passed on PHP 8.4 and 8.5: [run 135](https://github.com/thenostromo/extension-lens/actions/runs/52251690350).
- The accepted QA selection policy is recorded in [ADR 0018](../adr/0018-balanced-qa-scenario-selection.md). Historical unresolved totals and stress-test processing order are clarified in the EL-007-FIX-004 follow-up; prior validation reports remain unchanged.
- CLI reports version `0.1.0`; its `analyze --help` exposes JSON/Markdown, platform, semantic, AI, and QA modes.
- Product documentation, security boundaries, release notes, report links, and installation instructions are prepared in this branch.
- The accepted contract and schema files remain byte-for-byte unchanged in the approved release commit; the final CI pipeline verified frozen-file integrity.

## Installation matrix

| Check | Result | Evidence / qualification |
|---|---|---|
| Clean source checkout | Passed in GitHub Actions | Both PHP matrix jobs checked out the commit and completed the quality pipeline. |
| Production-only `composer install --no-dev --prefer-dist` | Passed in GitHub Actions run 143, PHP 8.4 and 8.5 | The archive check extracts the Composer source archive into a temporary directory and installs its locked runtime dependencies. |
| CLI without development dependencies | Passed in GitHub Actions run 143, PHP 8.4 and 8.5 | The archive test asserts development packages are absent, then runs the extracted CLI against an external synthetic fixture. |
| Separate Composer consumer with custom `vendor-dir` | Passed in GitHub Actions run 143, PHP 8.4 and 8.5 | `tools/test-installed-binary.sh` installs the package as a runtime dependency in an isolated consumer with `custom_vendor`. |
| Composer-installed binary | Passed in GitHub Actions run 143, PHP 8.4 and 8.5 | Verified `--version`, `analyze --help`, empty target, and useful v4 JSON, v5.0.1 JSON, v7.0.1 JSON, and semantic+QA Markdown modes. |
| Valid / invalid / empty target exit codes | Passed in local smoke suite and Actions | Useful synthetic reports returned 0; invalid input paths returned 2; empty target returned 3. |
| Composer archive completeness | Passed locally and in GitHub Actions run 143 | The archive contains `composer.json`, `composer.lock`, `LICENSE`, executable `bin/extension-lens`, and `src/`; `.env`, vendor, tests, fixtures, validation/evaluation reports, credential patterns, and local development files are absent. |
| Local tag-based Composer resolution simulation | Not run | The source checkout has no published tag, and registry access from the local container is DNS-blocked. Exact version resolution remains a post-publication check. |

No Composer registry installation is claimed. Packagist availability has not been established.

## Quality status

Local checks completed: PHPUnit passed (189 tests, 7,686 assertions); PHPStan passed; PHP-CS-Fixer passed; `composer validate --strict` passed; PHP syntax checks passed; active schema meta-validation and report validation passed; CLI smoke tests passed; committed Markdown examples matched fresh output byte-for-byte; and Composer archive contents/exclusions passed. The schema check separately reported the known frozen v5.0.0 defect and v7.0.0 transitive dependency on it; active 5.0.1/7.0.1 references resolve locally.

GitHub Actions passed on PHP 8.4 and 8.5 for the final PR revision in [run 149](https://github.com/thenostromo/extension-lens/actions/runs/52262929558) and [run 150](https://github.com/thenostromo/extension-lens/actions/runs/52262935701), then passed again after merge in [run 151](https://github.com/thenostromo/extension-lens/actions/runs/52263174214). These runs include strict Composer validation and audit, PHP syntax, PHPUnit, PHPStan, PHP-CS-Fixer, schema checks, CLI smoke tests, deterministic example comparisons, installed Composer binary checks, and production archive verification. The local container had DNS limitations for some Composer checks earlier; the full network-enabled CI matrix passed. Frozen contract/schema integrity is verified for the release commit.

## Publication and post-release verification

- Approved release commit: `dee96744958e2d816e40212463ab1bd358ff6e52`; this commit was not modified after tagging.
- Annotated tag: [v0.1.0](https://github.com/thenostromo/extension-lens/releases/tag/v0.1.0). Tag object: `a9155065598a1f98d1f31cf9d0b8efe2b9625726`; its target is the approved release commit. The tag is annotated and unsigned.
- Public GitHub Release: [ExtensionLens v0.1.0 — First Public Release](https://github.com/thenostromo/extension-lens/releases/tag/v0.1.0), published 2026-12-28.
- Uploaded source archive: [extension-lens-v0.1.0-source.zip](https://github.com/thenostromo/extension-lens/releases/download/v0.1.0/extension-lens-v0.1.0-source.zip). SHA-256: `78756f229a20c0739ae721128230ddb12171d3c7569c6527d3752c3a5ad2ca95`. The accompanying `SHA256SUMS` asset was downloaded and verified against the archive.
- Downloaded archive inspection passed: Composer metadata, lock file, LICENSE, executable and runtime PHP files are present; development files, fixtures, local environment files, and private validation/evaluation paths are absent.
- Exact-version Composer installation passed in a clean temporary project with an explicit HTTPS VCS repository. Composer resolved `thenostromo/extension-lens:0.1.0` to source reference `dee96744958e2d816e40212463ab1bd358ff6e52`; production installation used `--no-dev --prefer-dist`.
- The Composer-installed binary reported `ExtensionLens 0.1.0`, displayed help, and generated v4.0.0 JSON, v5.0.1 semantic JSON, v7.0.1 QA JSON, and QA Markdown from an external synthetic fixture. Valid input returned 0, invalid input 2, and an empty target 3. No target code or AI provider was executed.
- Repository description and the six requested topics are set. Packagist registration was not performed and availability is not claimed.
