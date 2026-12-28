# EL-010 Proposal: A task-oriented human-readable report

## Why propose a change

OpenBlogware 5.5.0 produces a valid, evidence-rich static report: 62 deterministic semantic capabilities, 12 component relationships, and 100 displayed QA scenarios. The current Markdown is readable at the sentence level after EL-010's escaping correction, but it still reads like an inventory. Repeated DAL and migration entries push workflow-level explanation below the fold, while 98 QA candidates are omitted by the output bound. This proposal is for owner review only. It does not change rendering, JSON, or any report contract.

## Proposed sections

1. **Extension overview** — package, declared version, plugin class, platform detection, declared dependencies, and a clear statement that declarations do not verify compatibility.
2. **Functional summary** — a small number of deterministic capability groupings with concise descriptions and direct support references. Keep direct facts distinct from derived semantic observations.
3. **Affected Shopware areas** — group established declarations under Storefront, Store API, product suggestion, CMS, SEO, sitemap, cache, DAL, configuration, migration, and lifecycle. A missing group means “not reported in the supported subset,” not “the extension does not use it.”
4. **Integration points** — show routes, event subscriptions, service declarations/decorations, and repository operations under the relevant area. Keep declared wiring separate from effective runtime behavior.
5. **Configuration and data model** — show configuration field names and labels, separately list literal access keys, then summarize entity definitions, fields, extensions, and migrations. Do not invent a relation between a field and an access unless facts establish it.
6. **Recommended manual checks** — group repetitive checks into functional review tasks while retaining every child scenario's stable identity, direct fact IDs, evidence locations, and unresolved-record locators.
7. **Unknowns and limitations** — organize unresolved and unexamined areas by category; keep analysis status, omitted counts, and runtime limits visible.
8. **Technical evidence appendix** — stable fact/evidence IDs, relative path and lines, source declaration, and a cross-reference from each human-readable finding or grouped check.

## OpenBlogware example for review

The following is a compact proposed presentation of records from the actual generated v5 and v7 reports. It is an editorial example, not a new generated output or a claim that the declared behavior has been exercised.

Provenance labels are deliberate: **[AUTO]** means the item and cited fact IDs came from ExtensionLens output; **[MANUAL SOURCE REVIEW]** means the cited source lines were inspected separately for this evaluation; **[PROPOSED QA]** means a suggested human check derived from those observations. A manually inspected code detail must not be presented as an ExtensionLens-detected fact.

### Extension overview

`werkstattl/openblogware` 5.5.0 declares Shopware dependencies at `~6.7.0`. Platform detection is confirmed by the report. The dependency constraint is declared metadata, not a compatibility guarantee.

### Functional summary

- **[AUTO]** The report identifies Storefront and Store API route declarations for search, detail, and RSS. It does not verify effective routes or handler execution. [v5 `F015`, `F065`, `F079`, `F089`, `F090`]
- **[AUTO]** The report identifies a decoration of Shopware's product suggestion route and a literal `enableSearchBox` access. [v5 `F037`, `F049`] **[MANUAL SOURCE REVIEW]** `ProductSuggestDecorated::load()` calls the decorated route, checks that key, and then queries blog entries (`src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:41-55`). Effective container wiring and runtime output remain unknown.
- **[AUTO]** The report identifies subscriber event facts and a sitemap URL provider service/tag. [v5 `F047`, `F048`, `F173`, `F174`] **[MANUAL SOURCE REVIEW]** The pinned source contains SEO updater and cache invalidation calls (`src/Subscriber/BlogCacheInvalidSubscriber.php:52-70,84-130`) and a sitemap service tagged at `src/Resources/config/services.xml:180-186`. Event execution and sitemap inclusion are not verified.

### Affected Shopware areas

| Area | [AUTO] Report finding | What remains to check |
| --- | --- | --- |
| Storefront | Blog detail, search, widget/pagelet and RSS route declarations | Effective paths, route scope, registration, access rules, and rendered behavior |
| Store API | `/store-api/blog` declaration and a repository search in its handler | Effective registration, permissions, filters and response behavior |
| Product suggestions | `ProductSuggestRoute` decoration and a literal config access | Effective decoration chain and behavior with the setting enabled and disabled |
| CMS, SEO, sitemap and cache | CMS configuration/lifecycle calls, SEO updater calls, sitemap service tag, and cache subscriber declarations | Event dispatch, generated URLs, cache effects, and complete Administration/Twig integration |
| Data and migrations | Blog entity families, repository operations, and migration classes | Current schema/data state; unsupported operations and complete upgrade behavior |

### Configuration and data model

The report lists ten declared configuration fields and four literal `SystemConfigService` accesses. It identifies `enableSearchBox`, `hideAnonymousAuthor`, and `cmsBlogDetailPage` among the access keys. It does not establish that the remaining declared fields are unused or that each access corresponds to a particular configuration field.

DAL records identify blog entry, author, and category entities, plus repository operations and extensions. The report should group repeated fields under those entity names, retaining each fact reference. It must not present that inventory as a complete Shopware schema. The static report contains 22 migration declarations; 16 migration operations are unresolved as unsupported.

### Recommended manual checks

- **[PROPOSED QA] Blog Storefront and Store API:** first inspect the effective route registry in an isolated installation, then verify only registered methods and paths. Review handler side effects before sending requests. Include the search/pagelet, detail, RSS, and Store API declarations in the evidence list. [AUTO refs: v5 `F015`, `F065`, `F079`, `F089`, `F090`]
- **[PROPOSED QA] Product suggestion integration:** review the decorator and its side effects; in an isolated test installation compare the effective suggestion path with `enableSearchBox` configured both ways. Treat these as proposed cases, not expected outcomes. [AUTO refs: v5 `F037`, `F049`; manually reviewed source: `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:41-55`]
- **[PROPOSED QA] SEO, cache and sitemap:** review the service tag and handler code before dispatching any event; inspect effective service registration, sitemap inclusion, generated SEO URLs, and cache invalidation independently. [AUTO refs: v5 `F047`, `F048`, `F173`, `F174`; manually reviewed source: `src/Resources/config/services.xml:180-190`, `src/Subscriber/BlogCacheInvalidSubscriber.php:52-70,84-130`]
- **[PROPOSED QA] Lifecycle and migrations:** use a disposable test environment with synthetic data; review every migration and uninstall side effect before any lifecycle action. Never run destructive checks against production. [AUTO refs: v5 `F018`, `F020`, `F038`, `F046`, `F061`]

Each group must link to the exact child QA scenarios and facts it summarizes. Grouping should change only the presentation. If some scenario records do not fit, report omitted items; never discard their evidence silently.

### Unknowns and limitations

The source analysis and deterministic semantic result are `PARTIAL`. There are 89 unresolved source references, including dynamic subscriber events and unsupported migration operations. The QA report generated 198 candidates and displayed 100. Administration JavaScript, Twig behavior, complete runtime wiring, permissions, database state, compatibility, and executed outcomes remain unverified. No AI interpretation was performed in this evaluation.

### Technical evidence appendix (sample)

| Presentation item | Origin | Existing report references | Source location reviewed |
| --- | --- | --- | --- |
| Product suggestion decoration | [AUTO] fact; source independently reviewed | v5 `F037`; v5 `F049` | `src/Resources/config/services.xml:169-173`; `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:41-55` |
| Search route declaration | [AUTO] fact | v5 `F015` | `src/Controller/BlogSearchController.php:52-63` |
| Blog search route declaration | [AUTO] fact | v5 `F065` | `src/Controller/BlogSearchController.php:32-46` |
| Store API route declaration | [AUTO] fact | v5 `F089` | `src/Controller/StoreApi/BlogController.php:32-74` |
| Blog detail route declaration | [AUTO] fact | v5 `F090` | `src/Controller/BlogController.php:29-48` |
| RSS route declaration | [AUTO] fact | v5 `F079` | `src/Controller/BlogRssController.php:41-66` |
| Event subscription and handler | [AUTO] fact; source independently reviewed | v5 `F047`, `F048` | `src/Subscriber/BlogCacheInvalidSubscriber.php:52-70,108-111` |
| Declared compatibility | [AUTO] metadata | v4 metadata evidence | `composer.json:20-24` |

The exact generated files remain available as [v5 Markdown](../examples/openblogware-semantic-v5.md), [v7 QA Markdown](../examples/openblogware-qa-v7.md), and [v4 JSON](../examples/openblogware-static-v4.json). The proposal does not copy an inspectable AI context or source excerpt body into repository documentation.
