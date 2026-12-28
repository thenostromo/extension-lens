# EL-008 Release Readiness — v0.1.0

**Assessment: PREPARED FOR REVIEW; PUBLICATION NOT AUTHORIZED.** This report distinguishes checks completed in this repository from checks that can only be completed after a separately approved publication.

## Completed or locally verifiable

- PR #14 acceptance baseline was `6a37da64d953ac3a31b13c862f2a2ba30736f37d`; merge commit: `1b414704a58cd1e8a342bbf39612b621a83b164c`.
- PR #14 CI passed on PHP 8.4 and 8.5: [run 133](https://github.com/thenostromo/extension-lens/actions/runs/52244302188).
- Post-merge CI passed on PHP 8.4 and 8.5: [run 135](https://github.com/thenostromo/extension-lens/actions/runs/52251690350).
- The accepted QA selection policy is recorded in [ADR 0018](../adr/0018-balanced-qa-scenario-selection.md). Historical unresolved totals and stress-test processing order are clarified in the EL-007-FIX-004 follow-up; prior validation reports remain unchanged.
- CLI reports version `0.1.0`; its `analyze --help` exposes JSON/Markdown, platform, semantic, AI, and QA modes.
- Product documentation, security boundaries, release notes, report links, and installation instructions are prepared in this branch.
- Contract and schema files 1.0.0–7.0.0 and patch revisions 5.0.1/7.0.1 are intended to remain byte-for-byte unchanged; final integrity checks are recorded with the pull request quality results.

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

GitHub Actions run 143 passed the full quality matrix on PHP 8.4 and 8.5, including production source archive installation, `composer audit --locked`, CLI smoke tests, example comparisons, and installed-binary consumer tests: [run 143](https://github.com/thenostromo/extension-lens/actions/runs/52260503417). The final PR revision reruns the same pipeline; the [EL-008 branch Actions page](https://github.com/thenostromo/extension-lens/actions/workflows/ci.yml?query=branch%3Atask%2FEL-008) is the live final reference. Local `composer audit --locked` and direct clean archive install were blocked by container DNS failures for `repo.packagist.org` / `api.github.com`; CI completed these checks in its network-enabled environment. All 18 accepted contract/schema files were SHA-verified byte-for-byte against the EL-008 base commit `1b414704a58cd1e8a342bbf39612b621a83b164c`; no frozen file changed.

## Final publication checklist — not yet authorized

No step below has been performed. The reviewed candidate is the current [PR #15 HEAD](https://github.com/thenostromo/extension-lens/pull/15); the approved release commit must be recorded only after the owner accepts and merges the PR.

1. **Approve release commit:** record the exact post-merge commit SHA selected for v0.1.0 and confirm its CI checks.
2. **Create annotated tag:** after separate owner approval, create `git tag -a v0.1.0 <approved-commit-sha> -m "ExtensionLens v0.1.0"`, verify the tag target, then push that tag. Do not tag this release-candidate PR before acceptance.
3. **Publish GitHub Release:** create the release from the approved annotated tag using [the prepared release notes](../releases/v0.1.0.md). Upload only reviewed artifacts.
4. **Verify source archive and checksums:** download each GitHub Release artifact, calculate SHA-256 checksums, publish those checksums with the release, and inspect archive contents for required runtime files and absence of credentials, `.env`, private reports, temporary files, or local paths.
5. **Verify exact-version Composer installation:** in a clean consumer, install the exact published version using `composer require thenostromo/extension-lens:0.1.0` followed by `composer install --no-dev --prefer-dist`. Verify the resolved source reference, custom `vendor-dir` binary, version/help, and static JSON/Markdown/QA output against a synthetic fixture.
6. **Optional Packagist registration:** decide separately whether to register the package. Only after registration, verify that the exact version resolves from Packagist; do not imply availability before that check.
7. **Repository metadata:** proposed description: “Understand Shopware extensions through static source analysis, evidence-backed insights, optional AI interpretation, and actionable QA recommendations.” Proposed topics: `shopware`, `static-analysis`, `php`, `cli`, `extension-analysis`, `quality-assurance`.
8. **Record completion:** update this readiness report with the approved commit, tag and release URLs, artifact hashes, exact Composer resolution, installation results, and optional registry status.

Detailed post-publication steps are in [the release notes](../releases/v0.1.0.md#after-publication). Until those checks are completed, v0.1.0 is a release candidate prepared for review, not a published release.
