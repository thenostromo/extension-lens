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
| Production-only `composer install --no-dev --prefer-dist` | Blocked locally by DNS | A clean archive install attempted to resolve `api.github.com`; the container could not resolve it. |
| CLI without development dependencies | Not independently completed locally | The clean install above was blocked before dependency installation. |
| Separate Composer consumer with custom `vendor-dir` | Passed in GitHub Actions, PHP 8.4 and 8.5 | `tools/test-installed-binary.sh` installs the package as a runtime dependency in an isolated consumer with `custom_vendor`. |
| Composer-installed binary | Passed in GitHub Actions, PHP 8.4 and 8.5 | Verified `--version`, `analyze --help`, empty target, and useful v4 JSON, v5.0.1 JSON, v7.0.1 JSON, and semantic+QA Markdown modes. |
| Valid / invalid / empty target exit codes | Passed in local smoke suite and Actions | Useful synthetic reports returned 0; invalid input paths returned 2; empty target returned 3. |
| Composer archive completeness | Passed | A generated Composer source archive contains `composer.json`, `composer.lock`, `LICENSE`, `bin/extension-lens`, and `src/`; `.env`, vendor, tests, fixtures, and local caches are excluded by `.gitattributes`. |
| Local tag-based Composer resolution simulation | Not yet run | Optional if a local VCS simulation is practical; no real repository tag may be created. |

No Composer registry installation is claimed. Packagist availability has not been established.

## Quality status

Local checks completed: PHPUnit passed (189 tests, 7,686 assertions); PHPStan passed; PHP-CS-Fixer passed; `composer validate --strict` passed; PHP syntax checks passed; active schema meta-validation and report validation passed; CLI smoke tests passed; committed Markdown examples matched fresh output byte-for-byte; and Composer archive contents/exclusions passed. The schema check separately reported the known frozen v5.0.0 defect and v7.0.0 transitive dependency on it; active 5.0.1/7.0.1 references resolve locally.

GitHub Actions run 139 passed all checks on PHP 8.4 and 8.5, including `composer audit --locked`, CLI smoke tests, example comparisons, and the installed-binary consumer test. [Run 139](https://github.com/thenostromo/extension-lens/actions/runs/52253632405). Local `composer audit --locked` and direct clean archive production install were blocked by container DNS failures for `repo.packagist.org` / `api.github.com`; Actions verified audit and package installation from a clean CI environment. Contract/schema files 1.0.0–7.0.0 and patch revisions 5.0.1/7.0.1 were not modified; this PR changes no schema or contract path.

## Publication-only checks

These steps require owner approval and an actual immutable publication, and are deliberately not performed here:

- Create and push the approved `v0.1.0` tag.
- Publish a GitHub Release and inspect its uploaded artifacts and checksums.
- Register/publish to Packagist, if desired, and verify exact-version resolution.
- Install that exact published version in a clean Composer project with `--no-dev --prefer-dist`, then compare its executable and runtime files to the reviewed commit.
- Update the release readiness status with the tag, release URL, package URL, resolved source reference, and post-publication installation results.

Detailed post-publication steps are in [the release notes](../releases/v0.1.0.md#after-publication). Until those checks are completed, v0.1.0 is a release candidate prepared for review, not a published release.
