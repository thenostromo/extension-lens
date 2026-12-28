# EL-007-FIX-002 bounded-analysis follow-up

## Scope and verdict

This follow-up re-runs the original EL-007 immutable snapshots at default resource limits after adding stage budget allocation and platform output protections. It does not replace or edit the original [EL-007 report](EL-007-real-world-validation.md) or the [DAL follow-up](EL-007-FIX-001-DAL-follow-up.md). Their historical findings and the original overall **PARTIAL** verdict remain intact.

**Follow-up verdict: PARTIAL.** SwagMigrationAssistant now retains evidence-backed platform metadata and integration findings, produces deterministic semantic capabilities and relationships, and generates manual QA recommendations while staying within global limits. The scanner still indexes only 1,000 files, and QA's existing output ordering fills its 100-scenario cap with DAL scenarios while omitting 875 candidates. These results validate an improvement to bounded static analysis, not full extension coverage, runtime behavior, compatibility, or AI quality.

## Immutable snapshots and scope

The exact local snapshots from EL-007 were reused without modification:

| Target | Revision | Scoped files / bytes | Scoped fingerprint | Scanner indexed files / bytes after this change |
|---|---|---:|---|---:|
| SwagMigrationAssistant 20.0.0 | `5786d657e8f7893cede74f743a4fb040b2a908ed` | 1,066 / 3,271,701 | `eb5c17a40c0449c4530b4854c559fefdd6646d0d0ae73bb5aaeab071b7afca92` | 1,000 / 3,021,518 |
| OpenBlogware 5.5.0 | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | 277 / 574,804 | `c7326398beb46f8d024495e231b7a8e612ea30eaad56cf0b2c4253906d321830` | 276 / 573,696 |
| FroshPlatformTemplateMail 4.0.0 | `6158850a6f22b779fd562b5dc9f595434cd40990` | 32 / 54,875 | `fbdfda0b562bd700092cb2cfbec69cac6993523a63e4bae2db7ed2431ca845b9` | 31 / 53,799 |

Snapshot fingerprints were recomputed from sorted relative paths and file SHA-256 values and matched the original validation record. Scope remains root `composer.json`, root license, scanner-supported files under `src/` and root `Resources/`; development and test code are excluded. Scoped snapshot counts differ from scanner-indexed counts because the scanner applies its existing exclusions and file limit.

All three targets were analyzed locally from those snapshots. No target dependencies were installed, and no target code, scripts, migrations, containers, or runtime were executed. No network or AI provider request was made.

## Allocation policy exercised

Default global limits remain 10,000 facts and 10,000 unresolved records. Platform-capable analysis assigns 6,500 facts and 7,500 unresolved records to generic PHP extraction, reserving 3,500 facts and 2,500 unresolved records for the platform stage. Platform metadata/detection receives a protected 40% sub-budget; service declarations are capped at 25% of platform capacity. Other platform records share the rest. `--platform=none` gives generic extraction the full global ceiling. The policy and trade-offs are recorded in [ADR 0016](../adr/0016-bounded-analysis-budget-allocation.md) and [architecture documentation](../architecture.md).

The allocation does not increase scan limits or globally raise output caps. The scanner still prioritizes root `composer.json` within bounded root entry ordering. In SwagMigrationAssistant, the output used 6,500 generic facts plus 328 platform facts, below the 10,000 fact ceiling; 738 generic unresolved and 125 platform unresolved records stayed below the unresolved ceiling. Each generated fact had its linked evidence record. Source truncation, generic fact allocation, unsupported declarations, and platform-specific output limits remain separate causes; the Swag run reached the indexed-file and generic-fact boundaries, while `platform_limit_issues` remained zero.

## Reproducible commands

Environment: Linux, PHP 8.4.25. Wall time and peak RSS are `/usr/bin/time` host measurements; RSS is not PHP heap usage. Each invocation below was run twice against the same snapshot and both output files compared with `cmp`.

```bash
./bin/extension-lens analyze "$TARGET" > v4.json
./bin/extension-lens analyze "$TARGET" --semantic=static > v5.json
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static > v7.json
./bin/extension-lens analyze "$TARGET" --semantic=static --format=markdown > v5.md
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static --format=markdown > v7.md
```

All 15 first-pass CLI invocations returned `0`; all 15 repeated outputs matched byte-for-byte. The nine JSON reports validated against the accepted v4, v5, and v7 schemas. Every report was `PARTIAL` from actual supported-subset limits or unresolved declarations. No report was relabeled to avoid the known v5 schema defect: its malformed `required` placement in the `COMPLETE` conditional remains frozen and was not exercised by these naturally partial reports. A future complete-v5 validation remains blocked by that known schema defect and should be handled separately without changing this task's frozen schemas.

## SwagMigrationAssistant before and after

The before column is the original EL-007 v4/v5/v7 default-limit run. The after column uses this follow-up run. Values are from v7's validated upstream v5 report where applicable.

| Measure | Before | After |
|---|---:|---:|
| Indexed files / bytes | 1,000 / 3,021,518 | 1,000 / 3,021,518 |
| Parsed PHP files | 892 | 892 |
| Facts / evidence | 10,000 / 10,000 generic / platform facts | 6,828 / 6,828 total, including 328 platform facts |
| Unresolved records | 751 | 863 total: 738 generic + 125 platform |
| Platform detection | Incomplete, no platform facts or metadata | `CONFIRMED` indicators retained, `coverage_complete=false` because scanner source coverage is truncated |
| Plugin metadata | No retained useful metadata | `swag/migration-assistant`, declared `20.0.0`, plugin class, `shopware/core: ~6.7`, and two labels, each with retained metadata fact references |
| Platform records | 0 | 37 route declarations, 2 subscribers / 2 subscription declarations, 30 migrations, 170 DAL records, 2 lifecycle declarations; 0 emitted service, command, scheduled-task, and config-field records |
| Semantic capabilities / relationships | 0 / 0 | 236 / 34; semantic coverage `PARTIAL` |
| QA scenarios | 100 generated / 651 omitted | 100 generated / 875 omitted from 975 candidates; QA coverage `PARTIAL` |
| v4 / v5 / v7 JSON | 9,137,034 / 9,137,732 / 10,070,375 bytes | 6,565,249 / 6,775,118 / 7,572,439 bytes |
| v5 / v7 Markdown | 16,740 / 103,438 bytes | 150,258 / 247,938 bytes |
| Representative wall time, v7 | 2.29 s | 2.31 s |
| Representative peak RSS, v7 | 93,748 KiB | 82,972 KiB |
| CLI exit | 0 | 0 |

The platform improvements are measurable: retained plugin identity and detection evidence, 328 source-linked platform facts, 236 deterministic capabilities and 34 relationships, plus QA recommendations tied to declarations. Scanner truncation still means the report cannot claim complete coverage of the scoped source. The generic facts fall from the prior 10,000 ceiling to their allocated 6,500 ceiling; this is intentional budget allocation, not an increase to the limit.

The 100 QA scenarios are all `DAL_INTEGRATION`. This is a known consequence of the existing QA ordering and count limit; QA prioritization was explicitly out of scope. The report truthfully records 875 omitted candidates, but other applicable categories may not receive a generated scenario under that cap. This limits the breadth of immediate QA guidance despite the wider platform and semantic findings.

### Reference checks

The independently established EL-007 matrix remains the reference. Sampled source anchors were checked directly against the regenerated records:

| Source reference | Expected declaration | Regenerated observation |
|---|---|---|
| `composer.json:2,4,6,13,16,19` | Package/version/plugin declaration, core constraint, and optional storefront suggestion | Package/version/plugin class and core constraint are retained with metadata fact IDs. The suggested storefront package is not represented as a requirement. |
| `src/Controller/StatusController.php:59-65` | Named API route on `StatusController::getProfileInformation()` | Matching controller, method, name, and literal path are present as a declared route. Effective route registration and accessibility remain unverified. |
| `src/Migration/Subscriber/MessageQueueSubscriber.php:31,45-50` | Event subscriber and declared event mapping | Subscriber and subscription facts are present; this establishes a declaration only, not event dispatch. |
| `src/Core/Migration/Migration1536765935Connection.php:18-46` | Migration timestamp, update methods, and typed DBAL SQL call | Migration declaration and timestamp are present. `operation_categories` is empty because the SQL is supplied through a heredoc variable rather than a supported direct literal argument; no SQL operation was inferred. |
| `src/Migration/Run/SwagMigrationRunDefinition.php:29,48-62` | DAL definition, fields/associations, repository operations | DAL definition, field, and supported repository operation records are present. They do not reconstruct the complete effective schema. |
| `src/SwagMigrationAssistant.php:86,112-131` | `postInstall()` and `uninstall()` overrides | Both lifecycle declarations are present; neither is represented as executed. |
| `src/DependencyInjection/*.php` | Multiple `ContainerConfigurator` declarations, including decorators | No service records were emitted: current service discovery inventories PHP configurations named `services.php`; these files use other names. This is a supported-subset gap, not evidence that the extension has no service wiring. |

The supported report relationships resolve to direct facts and evidence validated by the CLI before serialization; JSON schema validation also passed. The manual source comparison above is category-stratified, not an exhaustive audit of every one of the 6,828 facts.

## OpenBlogware and FroshPlatformTemplateMail revalidation

| Target | Indexed files / bytes | Total facts / evidence | Platform facts / unresolved | Services | Routes / imports | Subscribers | Commands / tasks | Migrations | DAL records | Lifecycle | Semantic capabilities / relationships | QA generated / omitted | v4/v5/v7 schema | Status |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| OpenBlogware 5.5.0 | 276 / 573,696 | 2,424 / 2,424 | 188 / 30 | 34 | 9 / 2 | 5 | 0 / 0 | 22 | 21 | 3 | 62 / 12 | valid / valid / valid | PARTIAL |
| FroshPlatformTemplateMail 4.0.0 | 31 / 53,799 | 479 / 479 | 23 / 4 | 0 | 0 / 0 | 2 | 1 / 0 | 0 | 6 | 0 | 8 / 3 | valid / valid / valid | PARTIAL |

OpenBlogware retains the corrected association property names, constructor-specific storage/property mappings, local `ENTITY_NAME` resolutions, and schema-valid reports. Frosh retains the `frosh_template_mail` / `froshTemplateMail` DAL field and its previously validated static findings. Both outputs repeated byte-for-byte. Their indexed counts intentionally differ by one file from scoped snapshot counts due to the scanner's existing exclusions.

## Coverage limits and interpretation

- The 1,000 indexed-file limit excludes 66 of SwagMigrationAssistant's scoped files. The analyzer cannot establish that omitted files contain no additional findings.
- Generic AST facts are bounded to their 6,500 allocation when platform analysis may apply. This keeps the original global ceiling and leaves capacity for platform evidence.
- Platform service records are absent for Swag because its PHP service files do not match the currently recognized `services.php` filename convention. Their source declarations are not treated as absent.
- Swag command and scheduled-task findings remain empty within the indexed supported subset; the independent reference matrix also found no such declarations for the selected production source. This does not cover runtime or unsupported formats.
- The migration SQL heredoc did not become an operation category. Existing source references can be reviewed manually in a disposable environment; the report does not include SQL text or infer execution.
- QA did not sample across categories once its existing 100-item cap was reached. It reports omitted counts but does not guarantee category balance.
- The frozen v5 schema's `COMPLETE` branch defect remains unchanged and is a separate maintenance issue.
- No result establishes effective container behavior, runtime registration or execution, database state, verified compatibility, or full business logic.
