# EL-012: Functional summary validation

**Verdict: PARTIAL for product understanding; PASS for deterministic rendering and reference integrity.** The summary view is substantially shorter than detailed Markdown on these snapshots. It makes major declared integrations easier to find and preserves links to the existing records. It does not reconstruct the extension's complete business purpose, prove runtime behavior, or include every finding when presentation caps apply.

## Method and safety

The evaluation reused the EL-007 production scopes and immutable revisions. Inputs were the root `composer.json`, root license file, tracked scanner-supported files under `src/`, and root `Resources/`; development and test trees were excluded. The fingerprint and scope measurements are the previously reproduced EL-007-FIX-004 values. The actual ExtensionLens scan may index fewer files because its exclusions and limits still apply.

| Target | Immutable revision | Source-scope files / bytes | Scanner-indexed files / bytes |
| --- | --- | ---: | ---: |
| [OpenBlogware 5.5.0](https://github.com/Werkstattl/OpenBlogware/tree/e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14) | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` | 277 / 574,804 | 276 / 573,696 |
| [FroshPlatformTemplateMail 4.0.0](https://github.com/FriendsOfShopware/FroshPlatformTemplateMail/tree/6158850a6f22b779fd562b5dc9f595434cd40990) | `6158850a6f22b779fd562b5dc9f595434cd40990` | 32 / 54,875 | 31 / 53,799 |
| [SwagMigrationAssistant 20.0.0](https://github.com/shopware/SwagMigrationAssistant/tree/5786d657e8f7893cede74f743a4fb040b2a908ed) | `5786d657e8f7893cede74f743a4fb040b2a908ed` | 1,066 / 3,271,701 | 1,000 / 3,021,518 |

Only ExtensionLens static CLI analysis was run. No target code or scripts were executed, no target dependencies were installed, and no provider request was made. Reports were generated locally from the selected snapshots.

## Generated reports

All report commands used `--semantic=static --qa=static`. The detailed report is the existing Markdown renderer; summary output uses the new `--view=summary` presentation option. JSON remains unchanged.

| Target | Upstream / QA status | Facts / unresolved | Semantic capabilities / relationships | QA candidates / generated / omitted | Detailed Markdown | Summary Markdown |
| --- | --- | ---: | ---: | ---: | ---: | ---: |
| OpenBlogware | PARTIAL / PARTIAL | 2,424 / 89 | 62 / 12 | 198 / 100 / 98 | 1,300 lines, 195,639 bytes | 301 lines, 61,695 bytes |
| FroshPlatformTemplateMail | PARTIAL / PARTIAL | 479 / 25 | 8 / 3 | 35 / 35 / 0 | 449 lines, 46,953 bytes | 160 lines, 21,147 bytes |
| SwagMigrationAssistant | PARTIAL / PARTIAL | 6,828 / 738 | 236 / 34 | 975 / 100 / 875 | 1,532 lines, 251,288 bytes | 274 lines, 59,313 bytes |

The summary Markdown was regenerated after the grouping and evidence changes, generated twice per target, and matched byte-for-byte. The overview now surfaces selected high-value declarations from validated platform records. Semantic observations are ordered by overlap with evidence-backed platform integrations before the per-category presentation bound is applied. The appendix uses small batches of identifiers to make mappings easier to scan while retaining the original IDs and locations. DAL field declarations are now rendered on separate lines with their own fact references; field-rich definitions are no longer packed into a single long line. Detailed Markdown is still available and was generated from the same revision and CLI flags without `--view=summary`. The three current v4, v5.0.1, and v7.0.1 JSON outputs per target validated against the corresponding active schemas. The v7 wrapper preserves its upstream report; no JSON schema or contract was changed.

Each QA-enabled summary labels the upstream analysis status, overall v7 report status, QA generation status, and summary presentation coverage separately. Presentation coverage becomes `PARTIAL` when the summary's own bounds omit findings or references, even if the upstream analysis or QA generation status is otherwise complete. Grouped recommendations keep all distinct verification questions visible, retain shared setup and verification instructions, and call out differing scenario-specific details; details beyond the bounded presentation are counted and linked back to their Q references.

Examples:

- [OpenBlogware 5.5.0 functional summary](../examples/report-summary-openblogware-5.5.0.md)
- [FroshPlatformTemplateMail 4.0.0 functional summary](../examples/report-summary-frosh-platform-template-mail-4.0.0.md)
- [SwagMigrationAssistant 20.0.0 functional summary](../examples/report-summary-swag-migration-assistant-20.0.0.md)

## OpenBlogware review

The generated report includes evidence-backed declarations for these areas:

- **Store API and storefront routes:** route names, supported paths/methods, and handler identities are displayed when selected under the presentation cap. These remain declared route records; effective registration and accessibility are not asserted.
- **Product suggestions:** a service declaration says `Werkl\OpenBlogware\Content\SalesChannel\Suggest\ProductSuggestDecorated` decorates Shopware's `ProductSuggestRoute`. This is a declared integration relationship, not proof of effective container decoration or changed search results.
- **Configuration:** `enableSearchBox`, `hideAnonymousAuthor`, and other supported configuration names and literal `SystemConfigService` accesses are visible when selected. Defaults are not printed. An access is not treated as proof that a field controls that access path unless the report has an explicit supported relationship.
- **CMS and data model:** blog entities and CMS page extensions are reported with supported fields and relationships. Associations without a distinct local storage name remain represented with an unknown storage name where the source does not establish one.
- **Events, SEO and cache-related declarations:** subscriber mappings and handler identities are shown where resolved. Names such as `BlogCacheInvalidSubscriber` do not independently establish a cache outcome.
- **Sitemap:** tagged service declarations are prioritized in the compact service selection when a `shopware.sitemap_url_provider` declaration is present; its tag and service remain source declarations, not proof of effective sitemap output.
- **Migrations and lifecycle:** migration timestamps and statically visible operation categories, plus declared lifecycle methods/calls, are surfaced. No migration or lifecycle operation is run.

The summary better exposes a service decorator and the extension's broad Shopware integration areas than a flat list of facts. It still cannot answer “what does the extension do?” as a complete narrative. The current supported semantic capabilities describe concrete declarations (for example search/repository operations and routes), but they do not explain all conditions across the full program.

## Usefulness by review question

| Question | Assessment | Boundary |
| --- | --- | --- |
| What does the extension do? | Partially answered by metadata and deterministic capability descriptions. | No complete business-logic reconstruction or holistic purpose inference. |
| Which Shopware areas does it affect? | Supported integration categories and declarations are grouped. | “Affected” means statically declared or observed in supported code, not verified runtime impact. |
| Which existing functionality may be affected indirectly? | Service decoration explicitly identifies a declared Shopware service target. | The renderer cannot establish effective decoration or runtime effects. |
| Which configuration options influence behavior? | Names and literal access methods are shown separately. | No relationship is asserted without direct supported evidence; defaults are omitted. |
| Which entities and migrations are involved? | Supported DAL declarations, fields, operations, migration names/timestamps/categories are visible. | Not a complete schema or database-state reconstruction. |
| Which events and services are involved? | Resolved subscriptions, handlers, tags, aliases and decorators are traceable. | Static registration evidence does not establish runtime registration or dispatch. |
| What should be manually verified? | Grouped QA checks retain scenario IDs, direct fact references and safe setup guidance. | OpenBlogware has 198 candidates and 98 omitted by the QA output limit; grouping does not restore omitted upstream scenarios. |
| What remains unknown? | Unresolved categories, selected source paths/lines and coverage status are shown. | Summary caps omit some individual records and references, with counters; detailed Markdown/JSON remains necessary for exhaustive review. |

## Readability, coverage and integrity

Line count reductions are 76.8% for OpenBlogware (1,300 to 301), 64.4% for FroshPlatformTemplateMail (449 to 160), and 82.1% for SwagMigrationAssistant (1,532 to 274). Byte reductions are 68.5%, 55.0%, and 76.4%, respectively. The updated summary spends additional lines on distinct grouped QA objectives and field-level DAL evidence so the concise view does not hide migration references, QA differences, or individual field attribution. Summary text can still contain long Markdown lines in the evidence appendix because full fact/evidence IDs are retained for exact traceability; rendered Markdown wraps those lines in a normal viewer.

Repeated QA checks are grouped only when the category and verification question match. Distinct questions remain separate. The summary shows a bounded number of representative titles and explicit “additional titles summarized” text. It also reports source QA candidates, generated scenarios, QA omissions, summary presentation omissions, and omitted fact references. These figures represent different limits and are not interchangeable.

Fact labels (`F...`) resolve to original direct fact IDs, evidence IDs, relative paths and existing line ranges, including migration records. QA labels (`Q...`) resolve to original scenario IDs even when no fact reference is present; unresolved labels (`U...`) resolve to report-local locators and their existing paths/lines independently of fact references. Grouped QA output retains every distinct verification question, preserves shared guidance, and lists differing prerequisites, steps or limitations when present. Scenario-specific details beyond the display bound are explicitly counted and point back to the referenced scenarios. The renderer does not invent source positions or modify report records. A bounded summary may omit findings and references; the complete upstream JSON and detailed Markdown should be used when exhaustive enumeration is required.

## Limitations

- SwagMigrationAssistant remains scanner-truncated at 1,000 of 1,066 scoped files; the report cannot establish that omitted files contain no additional integrations.
- SwagMigrationAssistant and OpenBlogware QA outputs are capped at 100 scenarios. The summary does not rebalance or regenerate scenarios.
- Static analysis does not verify effective routes, service-container resolution, event dispatch, task execution, configuration outcomes, database state, compatibility, or runtime side effects.
- Unsupported formats or dynamic declarations remain unresolved or outside the supported subset. The report does not imply that unlisted Administration, Storefront, Twig, sitemap, or other behavior is absent.
- Markdown escaping protects the presentation structure but is not a general-purpose secret scanner.
- The current view is static only; AI-enhanced summaries are not part of EL-012.
