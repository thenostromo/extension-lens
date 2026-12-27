# EL-007 Real-world validation

## Verdict

**Overall verdict: PARTIAL.** The static MVP produced useful, repeatable reports for two targets, and exposed a report-schema defect on OpenBlogware. SwagMigrationAssistant exceeded scanner and fact-output limits, so the platform analyzer did not preserve the plugin metadata and integration records needed for a meaningful category review. This evaluation covers static declarations only. It does not evaluate AI quality, runtime behavior, installation, effective container configuration, or compatibility.

| Target | Verdict | Reason |
|---|---|---|
| FroshPlatformTemplateMail 4.0.0 | PARTIAL | Useful static findings and valid v4/v5/v7 JSON; source/platform analysis is marked partial and the XML service resource prototype is unresolved. |
| OpenBlogware 5.5.0 | PARTIAL | Broad, useful static findings, but all generated v4/v5/v7 JSON reports fail their schemas because DAL association `property_name` is emitted as `null` where the frozen schema requires a string. Some statically expressible DAL names/relationships are also missed. |
| SwagMigrationAssistant 20.0.0 | PARTIAL | The 1,000 indexed-file and 10,000-fact ceilings are reached. Reports validate structurally but contain no platform facts, metadata, or capabilities; QA output is dominated by unresolved records and 651 scenarios are omitted. |

## Scope and reproducibility

### Acquisition and immutability

The requested public repositories were acquired from immutable GitHub tree/blob data. A direct `git clone` could not resolve GitHub from the shell environment, so the evaluation used the GitHub API to reconstruct the selected text-file snapshots outside this repository. Every fetched file's local Git blob object ID was compared with the SHA recorded by the immutable GitHub tree. No target dependencies were installed; no target PHP, Composer script, migration, Shopware runtime, or application process was executed. Analysis after acquisition was local and offline.

The analysis scope was deliberately limited to each revision's root `composer.json`, root license file, and tracked scanner-supported files under `src/` and root `Resources/`. Tests, development tooling, binary assets, and unsupported extensions were not part of this source scope. This is a declared sample scope, not a claim that the entire repository was inspected by ExtensionLens.

| Repository / selected tag | Commit | Root tree | License file and declaration | Composer package / version | Declared Shopware constraints |
|---|---|---|---|---|---|
| [FriendsOfShopware/FroshPlatformTemplateMail](https://github.com/FriendsOfShopware/FroshPlatformTemplateMail/tree/6158850a6f22b779fd562b5dc9f595434cd40990), `4.0.0` | `6158850a6f22b779fd562b5dc9f595434cd40990` | `1e65487850478b3b09f29f9b0b1594cbf0ee64fa` | `LICENSE.md`, MIT | `frosh/frosh-platform-template-mail`, `4.0.0` | `shopware/core`: `~6.5.8 || ~6.6.0 || ~6.7.0` |
| [Werkstattl/OpenBlogware](https://github.com/Werkstattl/OpenBlogware/tree/e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14), `5.5.0` | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | `c04161c0dcace1cffc0c5973519d43960d4e8d01` | `LICENSE`, MIT | `werkstattl/openblogware`, `5.5.0` | `shopware/administration`, `shopware/core`, `shopware/storefront`: `~6.7.0` |
| [shopware/SwagMigrationAssistant](https://github.com/shopware/SwagMigrationAssistant/tree/5786d657e8f7893cede74f743a4fb040b2a908ed), `20.0.0` | `5786d657e8f7893cede74f743a4fb040b2a908ed` | `8f332d2d4ef10982b520ab402ab734646c6b29ef` | `LICENSE`, MIT | `swag/migration-assistant`, `20.0.0` | `shopware/core`: `~6.7`; `shopware/storefront` appears only in `suggest` |

The constraints above are declarations copied from the selected Composer metadata. They are not verified compatibility results. Selected revision identity, package metadata, and license are therefore attributable to the corresponding immutable commit, not a moving default branch.

| Target | Full tree tracked entries | Locally reconstructed scoped files | Scoped snapshot bytes | Snapshot SHA-256 fingerprint |
|---|---:|---:|---:|---|
| FroshPlatformTemplateMail | 42 | 32 | 54,875 | `fbdfda0b562bd700092cb2cfbec69cac6993523a63e4bae2db7ed2431ca845b9` |
| OpenBlogware | 378 | 277 | 574,804 | `c7326398beb46f8d024495e231b7a8e612ea30eaad56cf0b2c4253906d321830` |
| SwagMigrationAssistant | 1,201 | 1,066 | 3,271,701 | `eb5c17a40c0449c4530b4854c559fefdd6646d0d0ae73bb5aaeab071b7afca92` |

Fingerprint method: sort the relative file paths, emit each file's SHA-256 in the standard `sha256sum` manifest form, then SHA-256 that manifest. The local scope includes the root Composer and license files; ExtensionLens's indexed-file/byte counts below reflect files and bytes it accepted after its own exclusions and limits.

### Commands

Environment: Linux, PHP 8.4.25, the project checkout at the EL-007 branch baseline. Wall time and peak resident set size were measured per process with `/usr/bin/time`; RSS is reported by the host and is not a PHP heap measurement. Substitute an absolute local path for each target. All invocations were offline and returned exit code `0`.

```bash
./bin/extension-lens analyze "$TARGET" > report-v4.json
./bin/extension-lens analyze "$TARGET" --semantic=static > report-v5.json
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static > report-v7.json
./bin/extension-lens analyze "$TARGET" --semantic=static --format=markdown > report-v5.md
./bin/extension-lens analyze "$TARGET" --semantic=static --qa=static --format=markdown > report-v7.md
```

Each command was repeated with the same target snapshot and options. `cmp` confirmed byte-identical output for each repeated JSON and Markdown invocation. Report sizes below are bytes. JSON validation used the repository's Draft 2020-12 schemas and the same Opis JSON Schema resolver approach as the project tests.

## Independent source reference findings

This matrix was prepared from the selected source snapshots before examining ExtensionLens reports. It records source anchors, not runtime conclusions. Production source was separated from tests and development tooling by the declared scope.

| Area | FroshPlatformTemplateMail | OpenBlogware | SwagMigrationAssistant |
|---|---|---|---|
| Metadata and dependencies | `composer.json:2-3,11,29,48`; package/version, plugin type/class, core constraint. | `composer.json:2,4,7,21-23,32`; package/version, plugin type/class and core/admin/storefront constraints. | `composer.json:2,4,6,13,16,19`; package/version, plugin type/class, core requirement and optional storefront suggestion. |
| Services and decoration | `src/Resources/config/services.xml:6-11`; `_defaults`, namespace resource prototype and `instanceof` loader tag. Resource expansion requires conservative handling. | `src/Resources/config/services.xml:7-202`; explicit service declarations; `:169` decorates `ProductSuggestRoute`. | PHP configurator declarations at `src/DependencyInjection/migration.php:448,519`, including decoration of `CustomerIndexer` and `StockStorage`. |
| Events | `src/Subscriber/MailTemplateSubscriber.php:19-36` uses `MailTemplateEvents::MAIL_TEMPLATE_LOADED_EVENT`; `FlowSubscriber.php:23,41,46-50` declares `FlowSendMailActionEvent` and injects SystemConfigService. | `src/Content/Blog/BlogSeoUrlListener.php:17-26` declares `werkl_blog_entry.written`; other subscriber classes are present. | `src/Migration/Subscriber/MessageQueueSubscriber.php:45-50` declares worker failure/handled events. |
| HTTP | No supported route attribute/XML declarations found in the selected production source. | `src/Controller/BlogController.php:15-16,29-30`; class scope defaults plus method `GET /werkl_blog/{articleId}`. `Resources/config/routes.xml:3,8-9` imports additional routes/controller attributes. | `src/Controller/StatusController.php:36,59-65`; class scope/defaults and a declared API route; other API routes are present. |
| Commands and scheduled processing | `src/Command/ExportCommand.php:17-25` declares `frosh:template-mail:export` / `execute()`. No Shopware scheduled task/handler found. | No Symfony command or Shopware scheduled task declaration found in selected production PHP/XML/YAML. | No Symfony command or Shopware ScheduledTask declaration found. Messenger handler `MigrationProcessHandler.php:21-42` is not treated as a scheduled task. |
| Configuration | `Resources/config/config.xml:8-14` declares boolean `debugMode`; FlowSubscriber accesses SystemConfigService. | `Resources/config/config.xml:8-98` declares ten fields; SystemConfigService access also exists in source. | No config.xml in the selected scope; `src/DataProvider/Service/EnvironmentService.php:22,49` injects SystemConfigService. |
| Migrations | No `MigrationStep` declaration found. | 22 production migration classes extend `MigrationStep`; representative `src/Migration/Migration1605031477CreateWerklBlogAuthorTable.php:19`. | 47 production migration classes extend `MigrationStep`; `src/Core/Migration/Migration1536765935Connection.php:18-46` has a typed DBAL Connection and literal SQL. |
| DAL | `src/Extension/Content/MailTemplate/MailTemplateExtension.php:14-31` extends MailTemplateDefinition and declares `StringField('frosh_template_mail', 'froshTemplateMail')`. | Entity definitions include `src/Content/Blog/BlogEntryDefinition.php:33`; extensions include `src/Content/Extension/TagExtension.php`, whose `getEntityName()` returns `TagDefinition::ENTITY_NAME` and whose fields include `ManyToManyAssociationField`. | `src/Migration/Run/SwagMigrationRunDefinition.php:29,48-62` declares fields/associations; additional definitions, extensions, and repository calls occur in source. |
| Lifecycle | No lifecycle override found on the plugin class in selected production source. | `src/WerklOpenBlogware.php:41-48,50-80,100` declares install, uninstall, update. | `src/SwagMigrationAssistant.php:86,112-131` declares postInstall and uninstall. |
| Unsupported UI/template areas | 8 Administration/Storefront/Twig files exist in the scoped inventory. | 182 such files exist. | 170 such files exist. Their presence is recorded as a coverage boundary; absent findings in those formats are not evidence that the extension lacks UI/template behavior. |

## Expected versus observed

Classification is category-stratified around the anchors above; it is not exhaustive verification of every report item. “Unsupported by MVP” means the current supported subset does not establish a finding, not that the source has no such behavior.

| Target / area | Reference expectation | Observed result and classification |
|---|---|---|
| Frosh metadata | One package, version, plugin class and core constraint. | **Correct.** Metadata and all four detection indicators surfaced with fact references. Declared constraint was not presented as verified compatibility. |
| Frosh event declarations | Two subscriber implementations; one event is a literal class constant on a supported external event class and another references a source-side constant. | **Partially correct.** Two subscriber declarations were present; one event mapping surfaced, while the other did not resolve. This is appropriately an unresolved/static-subset limit, not evidence that the subscriber does nothing. |
| Frosh command/config/DAL | Export command, `debugMode`, mail-template extension and repository calls. | **Correct for sampled declarations.** Command name and method, config field, one `StringField` with separate storage/property names, and supported repository operation facts appeared. |
| Frosh services/registration | XML namespace resource prototype and `instanceof` tag. | **Partially correct / unresolved.** The expansion cannot establish individual service declarations; no false effective registration was established. Manual review remains needed. |
| Frosh routes/migrations/lifecycle/scheduled tasks | No supported declarations in selected production scope. | **No supported findings.** This does not establish runtime absence or cover unsupported formats. |
| OpenBlogware metadata/services | Declared metadata; explicit XML service and `ProductSuggestRoute` decoration. | **Correct at sampled points.** 34 service declarations and the decoration were reported with source format/declaration evidence. These are declarations, not resolved effective container behavior. |
| OpenBlogware routes/events/config | Route imports, method-level routes, class-level Storefront/Store API scope defaults, event subscriptions, ten config fields/accesses. | **Mostly correct.** Nine route records included seven method-level declarations and two imports; class scope records remained distinct. Five subscribers/six subscriptions, ten config fields and four SystemConfig accesses appeared. Runtime route registration and event execution remain unverified. |
| OpenBlogware migrations/lifecycle | 22 migrations; install/uninstall/update; DAL classes and fields. | **Partially correct.** The migration count and lifecycle methods appeared. DAL class/field inventory was useful, but entity names and some extension relationships expressible through literal class constants were null; association `property_name: null` made every v4/v5/v7 report schema-invalid. The mismatch is a product defect, not an upstream source error. |
| OpenBlogware commands/scheduled tasks | No supported command or task declarations found. | **No supported findings** within the reviewed production scope. This says nothing about runtime extension behavior outside the supported declaration patterns. |
| Swag metadata and platform declarations | Metadata, service decorations, routes, events, migrations, DAL and lifecycle declarations. | **Omitted due to limits.** Scanner indexed 1,000 of 1,066 scoped files, and the 10,000 fact limit was reached. `platform_facts` is 0 and platform detection is `INCOMPLETE`; no category absence can be concluded. This is a material coverage failure for this target. |
| Swag scheduled tasks/commands | No Shopware scheduled task declaration or Symfony command found; Messenger handlers exist. | **Not assessable from report.** Platform output limit suppressed structured integration records. Independent source review found no supported task/command declaration in scope; Messenger handling is not a scheduled task. |

### Schema and evidence integrity

| Target | v4 | v5 | v7 | Evidence review |
|---|---|---|---|---|
| FroshPlatformTemplateMail | Valid | Valid | Valid | Sampled metadata, event, command, config and DAL fact IDs resolved to evidence paths and lines matching the source anchors. |
| OpenBlogware | **Invalid** | **Invalid** | **Invalid** | Sampled route, event, service, config, migration, lifecycle and DAL facts linked to their source files. However, `platform.dal[].fields[].property_name` is `null` for association fields; frozen schema v4 requires a string. Since v5 embeds v4 records and v7 embeds v5, all three fail. |
| SwagMigrationAssistant | Valid | Valid | Valid | Schema validity only; no platform facts survived output limits, so category evidence attribution could not be reviewed from the report. |

Example sampled attribution: OpenBlogware `detailAction` route fact `fact-6f93b7d4aee6d32a54021bfedc7f903ab0e4994db578bfa15a97b1a4f5564f60` points to the BlogController route declaration at source lines 29–30; the independent source shows the same `GET`, path and route name. The class-level `_routeScope` declaration at lines 15–16 is a separate record and was not treated as a standalone method endpoint. Frosh's DAL field fact for `frosh_template_mail` maps to the literal `StringField` constructor arguments in `MailTemplateExtension.php` line 20.

The reports use stable fact/evidence IDs and relative paths. Attribution review sampled records by category and format; it did not inspect every fact in the 2,424-fact OpenBlogware report. The generated JSON for OpenBlogware must not be treated as contract-conforming until the nullable field mismatch is corrected in a future product task.

## QA usefulness and report presentation

| Target | v5 capabilities / relationships | v7 generated / omitted scenarios | Practical assessment |
|---|---:|---:|---|
| FroshPlatformTemplateMail | 8 / 3 | 35 / 0 | Markdown makes the event, command, config field and DAL extension discoverable. Recommendations distinguish declarations from execution and flag unresolved service/event registration. The output remains partial, and 25 unresolved items account for much of the scenario set. |
| OpenBlogware | 62 / 12 | 100 / 114 | Useful grouping of routes, services, migrations, config, DAL and lifecycle. Scenario limit is reached; 114 candidates are omitted. QA examples include repeated field detail and are useful for inventory review, but do not prioritize migration or externally visible behavior by risk (no severity claims are made). The schema defect reduces trust in machine consumption. |
| SwagMigrationAssistant | 0 / 0 | 100 / 651 | The generated QA set consists of unresolved declarations and is not a practical integration guide. This demonstrates that successful CLI exit and schema-valid JSON do not mean useful platform coverage. |

Useful declaration-specific sample: OpenBlogware's v7 DAL recommendation identifies `BlogAuthorDefinition`, the `id`, `media_id`/`mediaId`, `first_name`/`firstName` fields and supported types, then recommends checking the reported definition with synthetic records in an isolated installation. This is actionable as a review pointer; it does not assert a complete DAL schema. For the BlogController, the source-backed route record gives `GET`, `/werkl_blog/{articleId}`, and `detailAction`; safe manual checking still requires consulting the effective route registry and reviewing handler side effects before sending controlled requests. Migration recommendations are limited to the reported declaration/operation categories and require a disposable environment. No QA scenario was executed.

## Performance and output measurements

| Target | Report | Indexed files / bytes | PHP parsed / parse errors | Facts / evidence | Unresolved | Capabilities / relationships | QA generated / omitted | Output bytes | Wall seconds | Peak RSS KiB | Exit |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| Frosh | v4 | 31 / 53,799 | 20 / 0 | 479 / 479 | 25 | — | — | 417,190 | 0.08 | 41,236 | 0 |
| Frosh | v5 | 31 / 53,799 | 20 / 0 | 479 / 479 | 25 | 8 / 3 | — | 426,059 | 0.09 | 41,916 | 0 |
| Frosh | v7 | 31 / 53,799 | 20 / 0 | 479 / 479 | 25 | 8 / 3 | 35 / 0 | 519,967 | 0.08 | 41,932 | 0 |
| Frosh | v5 Markdown | 31 / 53,799 | 20 / 0 | 479 / 479 | 25 | 8 / 3 | — | 16,751 | 0.08 | 41,372 | 0 |
| Frosh | v7 Markdown | 31 / 53,799 | 20 / 0 | 479 / 479 | 25 | 8 / 3 | 35 / 0 | 47,606 | 0.09 | 42,436 | 0 |
| OpenBlogware | v4 | 276 / 573,696 | 87 / 0 | 2,424 / 2,424 | 105 | — | — | 2,321,630 | 0.29 | 52,708 | 0 |
| OpenBlogware | v5 | 276 / 573,696 | 87 / 0 | 2,424 / 2,424 | 105 | 62 / 12 | — | 2,379,808 | 0.27 | 54,832 | 0 |
| OpenBlogware | v7 | 276 / 573,696 | 87 / 0 | 2,424 / 2,424 | 105 | 62 / 12 | 100 / 114 | 2,797,414 | 0.28 | 55,688 | 0 |
| OpenBlogware | v5 Markdown | 276 / 573,696 | 87 / 0 | 2,424 / 2,424 | 105 | 62 / 12 | — | 104,362 | 0.27 | 51,516 | 0 |
| OpenBlogware | v7 Markdown | 276 / 573,696 | 87 / 0 | 2,424 / 2,424 | 105 | 62 / 12 | 100 / 114 | 202,672 | 0.28 | 54,924 | 0 |
| SwagMigrationAssistant | v4 | 1,000 / 3,021,518 | 892 / 0 | 10,000 / 10,000 | 751 | — | — | 9,137,034 | 2.20 | 91,836 | 0 |
| SwagMigrationAssistant | v5 | 1,000 / 3,021,518 | 892 / 0 | 10,000 / 10,000 | 751 | 0 / 0 | — | 9,137,732 | 2.28 | 100,064 | 0 |
| SwagMigrationAssistant | v7 | 1,000 / 3,021,518 | 892 / 0 | 10,000 / 10,000 | 751 | 0 / 0 | 100 / 651 | 10,070,375 | 2.29 | 93,748 | 0 |
| SwagMigrationAssistant | v5 Markdown | 1,000 / 3,021,518 | 892 / 0 | 10,000 / 10,000 | 751 | 0 / 0 | — | 16,740 | 2.24 | 85,816 | 0 |
| SwagMigrationAssistant | v7 Markdown | 1,000 / 3,021,518 | 892 / 0 | 10,000 / 10,000 | 751 | 0 / 0 | 100 / 651 | 103,438 | 2.38 | 98,632 | 0 |

Indexed bytes, counts and output status come from reports; time/RSS are host measurements. The Swag source snapshot has 1,064 supported files before metadata files, but only 1,000 were indexed. OpenBlogware's 100-scenario cap omits 114 candidates; Swag's cap omits 651. “0 capabilities” on Swag is an output-limit result with incomplete platform detection, not a finding of no integration points.

## Limitations and prioritized follow-up

1. **P0: OpenBlogware schema mismatch.** Nullable association property names are valid source observations when the constructor does not provide a separate property name, but the v4 schema rejects `null`. Generated reports exit successfully while failing schema validation. Correct serializer/schema behavior only in a future explicitly reviewed product task; do not silently alter frozen contracts during EL-007.
2. **P0: large-target platform starvation.** SwagMigrationAssistant reaches scanner and global fact limits before platform output can be represented. Preserve platform-relevant facts under bounded analysis or make the prioritization/coverage behavior clearer in a future task. Current reports are not useful for the main requested category comparison.
3. **P1: DAL static resolution gaps.** OpenBlogware provides literal `self::ENTITY_NAME` returns and a `TagDefinition::ENTITY_NAME` reference, but report entity names and related definition are null. Several association field property names are also null. Verify and improve only with a focused analyzer task.
4. **P1: QA volume and ordering.** OpenBlogware and SwagMigrationAssistant reach the 100-scenario limit. The omissions are disclosed, but category-specific prioritization would improve practical review; this evaluation does not recommend silently raising the limit.
5. **P2: unsupported UI/templates.** Administration, Storefront and Twig files are present in all targets. Their behavior is outside the evaluated detector subset and should remain explicitly documented as unsupported, not reported as absent.
6. **Cross-cutting.** A PARTIAL status is correct for every target. No compatibility guarantee, effective route registry, effective service container, runtime event dispatch, scheduled execution, database state, business effect, or AI interpretation was validated.

## Quality and repeatability

All 15 requested report/presentation invocations returned CLI exit code `0`; each was repeated byte-for-byte. Frosh v4/v5/v7 and Swag v4/v5/v7 passed the corresponding JSON schemas. OpenBlogware v4/v5/v7 failed due to the DAL `property_name` mismatch described above. Markdown outputs were generated and repeat-compared; they do not have a JSON schema. No ExtensionLens feature code was changed as part of this validation documentation.

