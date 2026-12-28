# EL-007-FIX-004 QA selection follow-up

## Scope and verdict

**Follow-up verdict: PARTIAL.** Category-balanced selection removes avoidable QA output starvation for the three EL-007 snapshots. All categories with a valid candidate were represented when the 100-scenario output limit allowed it. This validates selection over the current supported static findings; it does not establish full source coverage, runtime behavior, compatibility, database state, business outcomes, or AI quality.

The original EL-007 report and earlier follow-ups remain unchanged historical evidence. No target code or scripts were executed, no target dependencies were installed, and no provider requests were made.

## Snapshot identity

The same local snapshots, immutable revisions, and production source scope from EL-007 were reused. The scope contains the root `composer.json`, root license file, and files under root `src/` and `Resources/`; development and test trees are excluded.

Fingerprint reproduction sorted the scope's relative paths and emitted each file in standard `sha256sum` manifest form (`<file SHA-256>  ./<relative path>\n`). SHA-256 of that manifest matched every historical fingerprint:

| Target and revision | Scoped files / bytes | Recomputed fingerprint | Historical fingerprint | Result |
|---|---:|---|---|---|
| FroshPlatformTemplateMail 4.0.0, `6158850a6f22b779fd562b5dc9f595434cd40990` | 32 / 54,875 | `fbdfda0b562bd700092cb2cfbec69cac6993523a63e4bae2db7ed2431ca845b9` | same | match |
| OpenBlogware 5.5.0, `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | 277 / 574,804 | `c7326398beb46f8d024495e231b7a8e612ea30eaad56cf0b2c4253906d321830` | same | match |
| SwagMigrationAssistant 20.0.0, `5786d657e8f7893cede74f743a4fb040b2a908ed` | 1,066 / 3,271,701 | `eb5c17a40c0449c4530b4854c559fefdd6646d0d0ae73bb5aaeab071b7afca92` | same | match |

Scoped size is distinct from scanner-indexed size. In particular, SwagMigrationAssistant has 1,066 files in the scoped snapshot but the existing scanner indexes at most 1,000.

## Reproducible commands

For each target, use the same local snapshot path for the repeated command:

```sh
php bin/extension-lens analyze "$TARGET" --platform=auto
php bin/extension-lens analyze "$TARGET" --semantic=static
php bin/extension-lens analyze "$TARGET" --qa=static
php bin/extension-lens analyze "$TARGET" --semantic=static --format=markdown
php bin/extension-lens analyze "$TARGET" --qa=static --format=markdown
```

Every command was run twice. All 30 repeated outputs (five forms for three targets, two executions each) were byte-identical. All JSON reports validated against active schemas 4.0.0, 5.0.1, and 7.0.1. CLI exit code was `0` for every report. Markdown output was generated from the same deterministic report paths.

## Scenario category comparison

Candidate counts below are from the same current validated upstream report and supported rules. Each complete candidate set is below the 1,000-object intermediate cap, so category totals are available without intermediate omissions. “Previous selected” reproduces the previous category/title/ID global sort followed by the default first-100 selection on that same candidate set. It is not a claim that the historical validation stored a raw report for every target. `Omitted` is candidate count minus selected count.

| FroshPlatformTemplateMail category | Candidates | Previous selected | New selected | New omitted |
|---|---:|---:|---:|---:|
| Event subscriber | 2 | 2 | 2 | 0 |
| Console command | 1 | 1 | 1 | 0 |
| Configuration | 1 | 1 | 1 | 0 |
| DAL integration | 6 | 6 | 6 | 0 |
| Unresolved declaration | 25 | 25 | 25 | 0 |
| **Total** | **35** | **35** | **35** | **0** |

| OpenBlogware category | Candidates | Previous selected | Previous omitted | New selected | New omitted |
|---|---:|---:|---:|---:|---:|
| HTTP route | 7 | 7 | 0 | 7 | 0 |
| Event subscriber | 8 | 8 | 0 | 8 | 0 |
| Configuration | 14 | 14 | 0 | 14 | 0 |
| Database migration | 22 | 22 | 0 | 17 | 5 |
| DAL integration | 21 | 21 | 0 | 17 | 4 |
| Plugin lifecycle | 3 | 3 | 0 | 3 | 0 |
| Service declaration | 34 | 25 | 9 | 17 | 17 |
| Unresolved declaration | 89 | 0 | 89 | 17 | 72 |
| **Total** | **198** | **100** | **98** | **100** | **98** |

| SwagMigrationAssistant category | Candidates | Previous selected | Previous omitted | New selected | New omitted |
|---|---:|---:|---:|---:|---:|
| HTTP route | 32 | 0 | 32 | 24 | 8 |
| Event subscriber | 3 | 0 | 3 | 3 | 0 |
| Database migration | 30 | 0 | 30 | 24 | 6 |
| DAL integration | 170 | 100 | 70 | 24 | 146 |
| Plugin lifecycle | 2 | 0 | 2 | 2 | 0 |
| Unresolved declaration | 738 | 0 | 738 | 23 | 715 |
| **Total** | **975** | **100** | **875** | **100** | **875** |

For SwagMigrationAssistant, represented eligible categories increased from 1 of 6 (DAL only) to 6 of 6. OpenBlogware increased from 7 of 8 to 8 of 8. FroshPlatformTemplateMail already had all 5 of 5 eligible categories represented and all 35 candidates fit. No scenarios were added to categories without findings.

## Analysis and resource measurements

Measurements used Linux, PHP 8.4.25, and `/usr/bin/time`; RSS is host maximum resident set size, not PHP heap. File counts and byte counts are scanner output. All analysis and QA statuses remained `PARTIAL` because upstream source/static coverage was partial and, for OpenBlogware and SwagMigrationAssistant, QA candidates were omitted.

| Target | Indexed / parsed PHP files | Indexed bytes | Facts / evidence | Platform facts / unresolved | Total unresolved | Semantic capabilities / relationships | QA candidates / generated / omitted | v4 / v5.0.1 / v7.0.1 JSON bytes | v5.0.1 / v7.0.1 Markdown bytes | v7.0.1 seconds / peak RSS KiB |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| FroshPlatformTemplateMail | 31 / 20 | 53,799 | 479 / 479 | 23 / 4 | 25 | 8 / 3 | 35 / 35 / 0 | 417,190 / 426,059 / 510,442 | 16,751 / 44,429 | 0.09 / 41,532 |
| OpenBlogware | 276 / 87 | 573,696 | 2,424 / 2,424 | 188 / 30 | 89 | 62 / 12 | 198 / 100 / 98 | 2,316,016 / 2,374,334 / 2,719,609 | 102,774 / 181,236 | 0.28 / 51,376 |
| SwagMigrationAssistant | 1,000 / 892 | 3,021,518 | 6,828 / 6,828 | 328 / 125 | 738 | 236 / 34 | 975 / 100 / 875 | 6,565,249 / 6,775,118 / 7,349,419 | 150,258 / 216,700 | 2.48 / 76,100 |

The prior EL-007-FIX-003 single-run measurements for v7 were 0.09 s / 42,316 KiB, 0.26 s / 55,632 KiB, and 2.32 s / 82,668 KiB respectively. Current RSS was lower for all three; wall time differed by 0.00, 0.02, and 0.16 seconds. These are single host timings and do not establish a performance trend. Output byte sizes changed with selected scenarios and category order; no report field or scanner limit increased.

Some historical analysis counters do not match these fresh reports even though all three source fingerprints match. The earlier EL-007-FIX-003 table records 29 total unresolved references for Frosh, 119 for OpenBlogware, and 863 for Swag. The current serialized arrays contain 25, 89, and 738 respectively. `PlatformReport` already includes platform unresolved records in its total unresolved count. A strongly supported explanation is that the historical totals added the platform unresolved counts a second time (25 + 4 = 29; 89 + 30 = 119; 738 + 125 = 863). The old raw reports and aggregation steps were not independently verified, so this remains an explanation rather than a confirmed reconstruction. This follow-up records the current values and does not rewrite historical reports.

## Bounded-selection regressions

The unit suite covers limits 1, 2, 10, 100, and 1,000; all ten categories; an output limit below the eligible category count; uneven category sizes and redistribution; a single eligible category; duplicate records; invalid and oversized references; and exact `candidate_count = scenario_count + omitted_count` accounting. A synthetic input with 1,104 candidates emits one route and one command candidate before 1,100 DAL candidates, followed by two service candidates. DAL fills the 1,000 retained-object bound; the later service candidates exercise category-aware replacement, while route and command are already retained. The final set stays bounded, selected IDs repeat deterministically, and QA status is `PARTIAL` with omissions. This fixture verifies the implemented rule processing order rather than asserting that all DAL candidates precede every other category.

The output limit remains 100 by default and 1–1,000 when configured. Intermediate candidates remain capped at 1,000 objects, and identity tracking remains capped at 10,000 keys. Beyond the deduplication boundary, candidate counts may include duplicates; the report records this limitation. Selection is category balancing only, not a severity or risk order. Unresolved upstream declarations and scanner omissions remain visible only through the supported report coverage and QA limitations.

## Remaining limitations

- SwagMigrationAssistant remains scanner-truncated at 1,000 of 1,066 scoped files, and its detection coverage marks source coverage incomplete. No report establishes absence of findings in omitted files.
- QA still emits at most 100 recommendations by default; 875 of 975 supported candidates remain omitted for SwagMigrationAssistant. Category balancing changes representation, not total coverage.
- The eligible category set depends on supported platform declarations and upstream fact/evidence integrity. No category is synthesized from names or inferred behavior.
- The stable category order is not a risk ranking. QA recommendations remain manual and do not establish effective runtime registration or behavior.
