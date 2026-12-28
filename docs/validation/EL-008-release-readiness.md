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
| Clean source checkout | CI pending for this PR | Local source tree has installed development dependencies; CI must verify a fresh checkout. |
| Production-only `composer install --no-dev --prefer-dist` | Blocked locally by DNS | A clean archive install attempted to resolve `api.github.com`; the container could not resolve it. |
| CLI without development dependencies | Not independently completed locally | The clean install above was blocked before dependency installation. |
| Separate Composer consumer with custom `vendor-dir` | Script present; local run pending network | `tools/test-installed-binary.sh` uses an isolated consumer project and custom vendor location. |
| Composer-installed binary | Script present; local run pending network | The script invokes Composer's generated bin proxy. |
| Valid / invalid / empty target exit codes | CLI smoke suite passed | Empty target returned 3; invalid and unauthorized input paths are covered by the smoke script. |
| Composer archive completeness | Passed | A generated Composer source archive contains `composer.json`, `composer.lock`, `LICENSE`, `bin/extension-lens`, and `src/`; `.env`, vendor, tests, fixtures, and local caches are excluded by `.gitattributes`. |
| Local tag-based Composer resolution simulation | Not yet run | Optional if a local VCS simulation is practical; no real repository tag may be created. |

No Composer registry installation is claimed. Packagist availability has not been established.

## Quality status

Local checks completed: PHPUnit passed (189 tests, 7,686 assertions); PHPStan passed; PHP-CS-Fixer passed; `composer validate --strict` passed; PHP syntax checks passed; active schema meta-validation and report validation passed; CLI smoke tests passed; and committed Markdown examples matched fresh output byte-for-byte. The schema check separately reported the known frozen v5.0.0 defect and v7.0.0 transitive dependency on it; active 5.0.1/7.0.1 references resolve locally.

`composer audit --locked` and a production-only clean install were blocked by container DNS failures for `repo.packagist.org` / `api.github.com`. The installed-binary test still needs the PR CI run. Final GitHub Actions status must be attached after the PR is opened and both PHP matrix jobs finish. The successful PR #14 and post-merge runs above are acceptance evidence for the preceding task, not a substitute for EL-008 CI.

## Publication-only checks

These steps require owner approval and an actual immutable publication, and are deliberately not performed here:

- Create and push the approved `v0.1.0` tag.
- Publish a GitHub Release and inspect its uploaded artifacts and checksums.
- Register/publish to Packagist, if desired, and verify exact-version resolution.
- Install that exact published version in a clean Composer project with `--no-dev --prefer-dist`, then compare its executable and runtime files to the reviewed commit.
- Update the release readiness status with the tag, release URL, package URL, resolved source reference, and post-publication installation results.

Detailed post-publication steps are in [the release notes](../releases/v0.1.0.md#after-publication). Until those checks are completed, v0.1.0 is a release candidate prepared for review, not a published release.
