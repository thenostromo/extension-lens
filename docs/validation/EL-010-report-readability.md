# EL-010 Report Readability and OpenBlogware Evaluation

## Scope and reproducibility

The evaluation target is OpenBlogware 5.5.0 at immutable commit [`e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14`](https://github.com/Werkstattl/OpenBlogware/commit/e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14), whose `composer.json` declares package `werkstattl/openblogware`, MIT licensing, version `5.5.0`, plugin type `shopware-platform-plugin`, and `shopware/core`, `shopware/storefront`, and `shopware/administration` constraints `~6.7.0` (`composer.json:2-7,20-24`). The local snapshot reported tag `5.5.0` and the exact commit above.

ExtensionLens analyzed the checked out source directly. No target dependencies were installed; no target PHP was executed; no Shopware instance or database was used. Repeated static JSON and Markdown invocations produced byte-identical output. The committed examples are generated with target argument `.` from the root of that snapshot:

```bash
php /path/to/extension-lens/bin/extension-lens analyze . --format=json
php /path/to/extension-lens/bin/extension-lens analyze . --semantic=static --format=markdown
php /path/to/extension-lens/bin/extension-lens analyze . --semantic=static --qa=static --format=markdown
```

Generated outputs:

- [Static v4 JSON report](../examples/openblogware-static-v4.json)
- [Static semantic v5 Markdown report](../examples/openblogware-semantic-v5.md)
- [Static semantic plus QA v7 Markdown report](../examples/openblogware-qa-v7.md)

The JSON report validates against schema 4.0.0. The v5 and v7 reports validate against schemas 5.0.1 and 7.0.1 respectively. The Markdown outputs are presentations of the corresponding validated CLI report data.

## Markdown readability changes

Before, the renderer escaped ordinary punctuation as if it were always Markdown syntax:

```text
- **Declared version:** 5\.5\.0
- **Plugin class:** Werkl\\OpenBlogware\\WerklOpenBlogware
- **Declared compatibility:** shopware/core: \~6\.7\.0
```

After, ordinary prose remains readable and identifiers with PHP namespace separators use inline code:

```text
- **Declared version:** 5.5.0
- **Plugin class:** `Werkl\OpenBlogware\WerklOpenBlogware`
- **Declared compatibility:** `shopware/core: ~6.7.0`
```

The renderer now escapes only inline syntax that can change the surrounding document, encodes HTML delimiters, normalizes control characters and line breaks, and renders recognized qualified PHP names as literal code spans. Backtick-delimited values use a fence longer than any embedded backtick. Tests cover punctuation, namespace separators, HTML, links, images, strikethrough, backticks, line breaks, terminal controls, and the empty subscriber mapping message. It does not remove backslashes globally.

Semantic category names now render as labels such as “HTTP entry point” and “Data abstraction layer integration.” The empty mapping case reads “No event mapping could be statically resolved.” instead of “declares .”. Internal values in JSON are unchanged.

The renderer's safety behavior is bounded to its supported Markdown contexts; it is not a universal Markdown sanitizer or secret scanner.

## Snapshot analysis

The v4 report is `PARTIAL`, with 278 indexed files, 87 parsed PHP files, 606,051 indexed bytes, 2,424 direct facts, 89 unresolved source references, and no scanner or platform output-limit issue. Shopware detection is `CONFIRMED`. The platform report contains 34 services, 9 routes, 2 route imports, 5 subscribers, 10 configuration declarations, 4 configuration accesses, 22 migrations, 21 DAL records, and 3 lifecycle records. Semantic v5 is `PARTIAL` with 62 capabilities and 12 relationships. QA v7 is `PARTIAL`: 198 candidate scenarios, 100 generated and 98 omitted by the scenario limit.

The report's supported subset exposes the following concrete source-backed integration points:

| Area | Source-backed observation | Independent source reference |
| --- | --- | --- |
| Storefront blog and search | Blog detail, search, widget/pagelet and RSS route declarations; the class-level storefront defaults remain distinct from method-level route records. | `src/Controller/BlogController.php:16,29`; `src/Controller/BlogSearchController.php:16,32-46,52-63`; `src/Controller/BlogRssController.php:21,41` |
| Store API | A `store-api` class-level scope declaration and `/store-api/blog` GET/POST declaration; its handler builds criteria and performs a repository search. | `src/Controller/StoreApi/BlogController.php:17,32,68-74` |
| Product search decoration | XML decorates Shopware's `ProductSuggestRoute`; the class calls the decorated route, checks `enableSearchBox`, then looks up blog entries. These are declarations and visible code paths, not proof the decorator is active. | `src/Resources/config/services.xml:169-173`; `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:23-27,41-55` |
| SEO URLs and sitemap | A sitemap URL provider is tagged; a listener subscribes to blog indexer and sales-channel events; another subscriber declares SEO URL and cache handlers. | `src/Resources/config/services.xml:180-190`; `src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php:31-50`; `src/Subscriber/BlogCacheInvalidSubscriber.php:52-70,73-130` |
| Cache invalidation | Subscriber handlers call cache invalidation paths for blog and CMS changes. The report shows the declarations and supported calls but does not prove event dispatch or cache effects at runtime. | `src/Subscriber/BlogCacheInvalidSubscriber.php:84-94,116-130,188-207` |
| CMS | Config exposes a CMS detail page selection; lifecycle helper source creates CMS page data and writes a config key. CMS resolvers and Administration assets exist, but JavaScript and Twig behavior is outside the current full static semantic subset. | `src/Resources/config/config.xml:15-20`; `src/Util/Lifecycle.php:23-36`; `src/Content/Blog/DataResolver/BlogCmsElementResolver.php:22-40` |
| Configuration | Ten fields are declared and four literal `SystemConfigService` accesses are found. The access set includes `enableSearchBox`, `hideAnonymousAuthor`, and `cmsBlogDetailPage`; the renderer does not claim that every declared field has an observed access relationship. | `src/Resources/config/config.xml:8-20,23-40`; `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:48`; `src/Content/Blog/Subscriber/BlogSubscriber.php:180`; `src/Page/Blog/BlogPageLoader.php:116` |
| DAL and migrations | The report includes entity definitions/extensions, repository operations, and 22 migration declarations. Sixteen migration operations are unresolved as unsupported; no database state is checked. | `src/Content/Blog/BlogEntryDefinition.php`; `src/Migration/`; `src/WerklOpenBlogware.php:74-98` |
| Lifecycle | The plugin declares install, uninstall, and update methods; the uninstall body visibly includes destructive table drops, and install delegates to lifecycle work. | `src/WerklOpenBlogware.php:41-48,50-98,100-110`; `src/Util/Lifecycle.php:23-36` |

The Sitemap provider and product suggestion decoration are particularly useful findings: they show integration with existing Shopware areas beyond the plugin's own blog routes. They do not prove that the configured services are effective or that runtime behavior succeeds.

## Usefulness against developer and QA questions

| Question | Assessment | What the report supports and what it leaves open |
| --- | --- | --- |
| What does the extension do? | Partially answered | Package description and declared blog, CMS, routes, DAL, SEO and search integrations provide a useful outline. Sixty-two semantic records are granular and repetitive, so the reader still has to assemble one concise product narrative. |
| Which Shopware areas does it affect? | Mostly answered | Storefront, Store API, product suggestion, CMS, SEO, sitemap, DAL, configuration, migration, lifecycle and cache-related declarations are visible. Administration UI and Twig templates are inventoried but not interpreted comprehensively. |
| Which existing functionality may be affected indirectly? | Partially answered | Product suggestion route decoration and CMS/SEO/cache/sitemap integrations are explicit. The report does not determine effective container wiring, downstream effects, or runtime reachability. |
| Which configuration options influence behavior? | Partially answered | Ten declared fields and four literal accesses are listed. It does not reliably join each field to the code path that uses it, and does not report runtime values. |
| Which entities and migrations are involved? | Partially answered | DAL records and migration classes are present; unsupported SQL/database constructs remain unresolved, and the full effective schema is not reconstructed. |
| Which events and services are involved? | Mostly answered | Subscriber classes, event mappings, service tags and decoration declarations are available with evidence. Registration at runtime is not established. |
| What should be manually verified? | Useful but crowded | QA has relevant declarations and explicit safety guidance, but 98 of 198 candidates are omitted. The current report can surface many similar field- or migration-level checks instead of one coherent workflow check. |
| What remains unknown? | Answered with limits | The v4 report is partial and has 89 unresolved records, including dynamic subscriber events, unsupported migration operations and service construction. `PARTIAL` is visible; not every unknown is summarized by functional area. |

### Requested areas

- **Blog storefront functionality:** routes and controller methods are available; Twig templates and complete storefront behavior are not reconstructed.
- **Product search decoration:** the service decoration and conditional `enableSearchBox` branch are both statically visible. Effective service resolution, product suggestion output and configuration state are unknown.
- **Store API:** the route and controller search operation are visible; authentication, permissions, effective route registration and response behavior are not verified.
- **SEO URLs:** declarations and calls to `SeoUrlUpdater` are visible. The final URL set and runtime update behavior are unknown.
- **Sitemap integration:** the provider service and `shopware.sitemap_url_provider` tag are reported; effective sitemap inclusion is not established.
- **Cache invalidation:** event mappings and invalidation calls are available; actual cache invalidation is not verified.
- **CMS integration:** config, CMS entities and resolver declarations are discoverable. Administration JavaScript, Twig composition, and effective page setup are not fully explained.
- **Migrations:** migration declarations and some operation categories are reported. Sixteen unsupported operations remain unresolved; current database state and upgrade safety are outside the report's claims.
- **Plugin lifecycle:** install, uninstall and update declarations are found, with some directly visible calls. Lifecycle methods have not been run, and destructive uninstall behavior requires careful review in a disposable environment.

## Offline AI context preview

Both previews were generated locally with the same selection settings and no credentials. The model value `preview-only` is a placeholder for preview metadata, not a selected model. No provider object was created and no request was sent.

Metadata-only preview:

```bash
php bin/extension-lens analyze . --semantic=ai --ai-provider=openai \
  --ai-model=preview-only --ai-context=selected-source --ai-preview
```

Inspectable context preview:

```bash
php bin/extension-lens analyze . --semantic=ai --ai-provider=openai \
  --ai-model=preview-only --ai-context=selected-source --ai-preview \
  --ai-preview-context --ai-max-request-bytes=524288 --ai-max-excerpts=100
```

The inspectable preview reported 100 selected facts, 78 excerpts, 173,012 context bytes and SHA-256 `cd14b622208767321e1694d21878f75f1f6f9a039c8111393807a54080e8cdd5`. It marked the context truncated and listed fact, overlap, per-excerpt and total-request-size limitations. Among its selected ranges were `BlogSearchController.php:52-65`, `BlogController.php:29-37`, `StoreApi/BlogController.php:32-75`, the SEO URL listener, and cache subscriber methods. Two selected excerpt records were truncated; none were marked redacted. A locally recomputed SHA-256 of the serialized context object matched the preview digest.

The detailed preview is JSON-only and can contain source excerpts. It is not committed in this PR. No live AI request was authorized or made, so AI-enhanced report usefulness is **not evaluated**. Any future request requires owner review of the exact sanitized preview and separate explicit authorization. Heuristic redaction cannot guarantee removal of all sensitive material.

## Gaps and limitations

The current reports are accurate as bounded static inventory, but not yet ideal as a first-read product explanation. In particular:

1. Many capability entries repeat one category title and describe a single method-level record rather than a user-visible functional area.
2. The report lists configuration declarations and accesses separately without asserting unproven relationships.
3. QA generation produces 198 candidates and displays the bounded first 100; related checks are not yet grouped into functional workflows.
4. Some migration operations and subscriber declarations remain unresolved. Empty or missing report categories do not prove absent functionality.
5. Administration JavaScript, Twig behavior, complete Shopware runtime wiring, permissions, and effective configuration are not verified.
6. No report establishes runtime compatibility, actual route accessibility, database state, business outcomes, or successful execution.

The proposed report organization and a compact OpenBlogware example for owner review are in the [report-structure proposal](../proposals/EL-010-report-structure.md). No full report restructuring or new schema is implemented in EL-010.
