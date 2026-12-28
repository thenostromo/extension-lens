# EL-007-FIX-003 — versioned schema and complete-state follow-up

## Scope and verdict

This follow-up revalidates the three local snapshots used by EL-007 after introducing report/schema patch revisions 5.0.1 and 7.0.1. It does not modify the historical EL-007 or DAL validation reports. Their findings and **PARTIAL** verdicts remain historical evidence. No target dependencies were installed; target PHP, scripts, migrations, containers, and runtime were not executed. No AI provider request was made.

**Follow-up verdict: PASS for schema correction and deterministic serialization; PARTIAL for real-world static coverage.** The active schema documents pass Draft 2020-12 meta-schema validation and all active references resolve locally. All nine v4/v5.0.1/v7.0.1 reports validate, and repeated JSON and Markdown outputs match byte-for-byte. Existing scanner limits and unsupported static subsets still constrain coverage.

## Schema correction and historical inventory

| Revision | Status | Schema document validation | Active upstream use |
|---|---|---|---|
| v1.0.0–v4.0.0 | Frozen | Draft 2020-12 meta-schema valid | v4 remains the default; v7.0.1 refers to v4.0.0 |
| v5.0.0 | Frozen historical | Known meta-schema failure: `required` is incorrectly an array-valued member of `analysis.properties` in `allOf[5].then`; the intended required keyword is ignored/invalid there | Not used by active v7.0.1 |
| v5.0.1 | Active patch revision | Meta-schema valid; COMPLETE semantic branch is represented and tested | Emitted by `--semantic=static`; referenced by v7.0.1 |
| v6.0.0 | Frozen and unchanged | Meta-schema valid; no independent blocking defect found in this work | Emitted by AI mode; referenced by v7.0.1 |
| v7.0.0 | Frozen historical | Its document is meta-schema valid, but `upstream_report.oneOf` transitively references defective v5.0.0 | Historical reports remain readable; not emitted by current QA mode |
| v7.0.1 | Active patch revision | Meta-schema valid and its active reference graph resolves offline | Emitted by `--qa=static`; references only v4.0.0, v5.0.1, and v6.0.0 |

The 5.0.1 correction moves `required: ["status"]` beside `properties` in the relevant analysis schema. The status rule itself remains the intended one: semantic `COMPLETE` cannot accompany overall `PARTIAL` analysis. The 7.0.1 wrapper retains the exact selected upstream report. New JSON Schema files have unique IDs. Historical contract/schema files 1.0.0 through 7.0.0 are checked against recorded SHA-256 values by PHPUnit.

`composer validate-schema` runs Python `jsonschema==4.23.0` in CI to meta-validate active documents and verify the local reference graph, then validates serialized PHP CLI reports with Opis. Validation makes no schema-network requests. It reports the frozen v5.0.0 meta-schema defect and v7.0.0 transitive dependency separately; historical files are not silently rewritten or described as valid.

Positive and negative checks exercise v5 COMPLETE/PARTIAL conditional behavior, v5 NOT_ANALYZED output, v7 wrappers with v4, v5.0.1, and v6 upstreams, AI preview, mocked provider output, and empty NOT_ANALYZED QA output. Contract 6.0.0 remained unchanged because no independent blocking defect was found.

## Snapshot scope

The same local snapshot directories and source scope recorded in the prior EL-007 follow-up were reused: root `composer.json`, root license, scanner-supported files below `src/` and root `Resources/`. The scoped file/byte totals match those records exactly. The copied snapshot directories do not contain Git metadata, so this run could not independently re-read their commit object IDs; revision IDs below are carried forward from the original immutable-snapshot records. The actual scope totals were recounted.

| Target | Recorded revision | Scoped files / bytes | Historical scoped fingerprint | Indexed files / bytes |
|---|---|---:|---|---:|
| FroshPlatformTemplateMail 4.0.0 | `6158850a6f22b779fd562b5dc9f595434cd40990` | 32 / 54,875 | `fbdfda0b562bd700092cb2cfbec69cac6993523a63e4bae2db7ed2431ca845b9` | 31 / 53,799 |
| OpenBlogware 5.5.0 | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | 277 / 574,804 | `c7326398beb46f8d024495e231b7a8e612ea30eaad56cf0b2c4253906d321830` | 276 / 573,696 |
| SwagMigrationAssistant 20.0.0 | `5786d657e8f7893cede74f743a4fb040b2a908ed` | 1,066 / 3,271,701 | `eb5c17a40c0449c4530b4854c559fefdd6646d0d0ae73bb5aaeab071b7afca92` | 1,000 / 3,021,518 |

The excluded-file and file-limit differences are scanner behavior, not a change to the analyzed source scope. Default global fact and unresolved ceilings remain 10,000 each. All runs returned exit code 0; all analysis statuses remained `PARTIAL` where upstream static coverage was partial.

## Revalidation commands and deterministic output

Commands were run against each existing local target path and repeated immediately with byte comparisons:

```bash
./bin/extension-lens analyze "$TARGET" > v4.json
./bin/extension-lens analyze "$TARGET" --semantic=static > v5.0.1.json
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static > v7.0.1.json
./bin/extension-lens analyze "$TARGET" --semantic=static --format=markdown > v5.0.1.md
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static --format=markdown > v7.0.1.md
```

All nine JSON reports validated against v4.0.0, v5.0.1, and v7.0.1. A second set of 15 JSON/Markdown invocations matched each first output byte-for-byte. The reports were kept outside the repository in `/tmp/extension-lens-el007-fix003/` and are not published as raw third-party reports.

The default v4 facts and source coverage did not change. The patch revisions change the schema version and validation path; they do not add detectors or alter report records.

## Measurements

Environment: Linux, PHP 8.4.25. `/usr/bin/time` wall time and maximum RSS are host measurements, not PHP heap measurements. Sizes are serialized output bytes. Each JSON/Markdown invocation was measured once; repeats were compared for determinism.

| Target | Indexed / parsed PHP | Total facts / evidence | Total unresolved | Platform facts / unresolved | Platform records (services; routes/imports; subscribers; commands; tasks; config; migrations; DAL; lifecycle) | Semantic capabilities / relationships | QA generated / omitted | v4/v5.0.1/v7.0.1 bytes | v7.0.1 time / peak RSS |
|---|---:|---:|---:|---|---|---:|---:|---:|---:|
| FroshPlatformTemplateMail | 31 / 20 | 479 / 479 | 29 | 23 / 4 | 0; 0/0; 2; 1; 0; 1; 0; 6; 0 | 8 / 3 | 35 / 0 | 417,190 / 426,059 / 519,967 | 0.09 s / 42,316 KiB |
| OpenBlogware | 276 / 87 | 2,424 / 2,424 | 119 | 188 / 30 | 34; 9/2; 5; 0; 0; 10; 22; 21; 3 | 62 / 12 | 100 / 98 | 2,316,016 / 2,374,334 / 2,791,444 | 0.26 s / 55,632 KiB |
| SwagMigrationAssistant | 1,000 / 892 | 6,828 / 6,828 | 863 | 328 / 125 | 0; 37/0; 2; 0; 0; 0; 30; 170; 2 | 236 / 34 | 100 / 875 | 6,565,249 / 6,775,118 / 7,572,439 | 2.32 s / 82,668 KiB |

Markdown sizes in the same order (v5.0.1 / v7.0.1) were 16,751 / 47,606 bytes for Frosh, 102,774 / 201,176 for OpenBlogware, and 150,258 / 247,938 for SwagMigrationAssistant. The reports preserve the earlier EL-007-FIX-002 counts and coverage. Swag still has 1,000 indexed files out of a scoped 1,066, 328 platform facts, 236 capabilities, 34 relationships, and 100 QA scenarios with 875 omitted candidates. QA category balancing remains out of scope; the current limit is filled by DAL recommendations in the Swag run.

## Schema verification matrix

| Input | Schema | Result |
|---|---|---|
| 3 scanner-generated v4 reports | v4.0.0 | Valid |
| 3 scanner-generated semantic reports | v5.0.1 | Valid |
| 3 scanner-generated QA reports (v4 upstream) | v7.0.1 | Valid |
| Synthetic complete semantic conditional | v5.0.1 | Valid |
| Synthetic `PARTIAL` with semantic `COMPLETE` | v5.0.1 | Rejected |
| Empty scanner target / `NOT_ANALYZED` semantic and QA | v5.0.1 / v7.0.1 | Valid; CLI exit remains 3 |
| Static QA wrapped v5.0.1 upstream | v7.0.1 | Valid |
| Mocked AI report and AI-composed QA wrapper | v6.0.0 / v7.0.1 | Valid; fake provider only |
| Active schema documents and refs | Draft 2020-12 | Meta-valid; all local active references resolve |
| Frozen v5.0.0 | Historical | Meta-schema invalid as documented |
| Frozen v7.0.0 | Historical | Direct document meta-valid; upstream graph includes defective v5.0.0 |

## Remaining limits

- The local snapshot directories lack Git metadata. Source counts match the prior scope record, but this pass could not independently resolve each snapshot's commit object ID.
- Scanner caps and unsupported constructs continue to produce partial reports; the patch revisions do not increase limits.
- Swag service declarations use PHP configuration paths not recognized by the current service discovery subset. Empty service records are not evidence of no runtime wiring.
- The v5.0.0 and v7.0.0 schemas remain historically defective in the exact ways listed above. Consumers needing current validation should select v5.0.1 and v7.0.1.
- Real-world analysis remains static. It does not establish effective container state, runtime registration or execution, database state, compatibility, or complete business logic.
