# EL-011 — OpenBlogware AI Interpretation Evaluation

## Status

**AI evaluation status: NOT RUN.** The offline context was inspected, but no real provider request has been authorized or sent. No AI usefulness, hallucination, or evidence-accuracy verdict is available yet. The static and deterministic report results below are reproducible; preview coverage describes only the context that would be supplied under the named configuration.

## Target and safety boundary

| Item | Value |
| --- | --- |
| Extension | OpenBlogware 5.5.0 |
| Repository | <https://github.com/Werkstattl/OpenBlogware> |
| Immutable commit | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` |
| Snapshot tag | `5.5.0` |
| Source scope | Repository root; ExtensionLens scanner exclusions and configured limits apply |
| Target execution / dependency installation | None |
| Provider requests | None |

The immutable checkout was analyzed locally. ExtensionLens did not install target dependencies or execute target code. The detailed preview contains sanitized source excerpts, so it remains a local inspection artifact and is not committed here. This document records its digest, limits, selected paths and ranges without reproducing excerpt bodies.

## Reproducible static reports

Commands below were run from the pinned OpenBlogware checkout. They use the project binary from the EL-010 merge source.

```bash
php /path/to/extension-lens/bin/extension-lens analyze . \
  > /tmp/openblogware-v4.json

php /path/to/extension-lens/bin/extension-lens analyze . \
  --semantic=static --format=markdown \
  > /tmp/openblogware-v5.md

php /path/to/extension-lens/bin/extension-lens analyze . \
  --semantic=static --qa=static --format=markdown \
  > /tmp/openblogware-v7.md
```

The regenerated outputs matched the committed EL-010 OpenBlogware examples byte-for-byte:

| Output | Contract | Status | Result |
| --- | --- | --- | --- |
| Static JSON | 4.0.0 | PARTIAL | 2,424 direct facts; 89 unresolved records; 278 indexed files; 87 parsed PHP files |
| Static semantic Markdown | 5.0.1 | PARTIAL | 62 deterministic capabilities; 12 relationships |
| Static semantic + QA Markdown | 7.0.1 | PARTIAL | 198 QA candidates; 100 generated; 98 omitted |

Examples: [v4 JSON](../examples/openblogware-static-v4.json), [v5 Markdown](../examples/openblogware-semantic-v5.md), and [v7 Markdown](../examples/openblogware-qa-v7.md). These are ExtensionLens-generated declarations and recommendations, not runtime verification.

## Offline preview reproduction

### Metadata-only preview

```bash
php /path/to/extension-lens/bin/extension-lens analyze . \
  --semantic=ai --ai-provider=openai --ai-model=preview-only \
  --ai-context=selected-source --ai-preview
```

Result: upstream `PARTIAL`, AI `PREVIEW`; 12 selected facts, 6 excerpts, 9,863 context bytes; digest `1a0a64356b9b5ee72828052beade6937e738d148cbea54abad2549d00b40560a`; context marked truncated. No credentials were required and no provider was contacted. The preview metadata says unresolved declarations were omitted to stay within the request-size limit.

### Inspectable selected-source preview

```bash
php /path/to/extension-lens/bin/extension-lens analyze . \
  --semantic=ai --ai-provider=openai --ai-model=preview-only \
  --ai-context=selected-source --ai-preview --ai-preview-context \
  --ai-max-request-bytes=524288 --ai-max-excerpts=100 \
  > /tmp/openblogware-ai-preview.json
```

This command emits source excerpts and must be treated as potentially sensitive. Inspect the sanitized context locally before any authorization to transmit it. Reproduction on the same target and options matched the prepared detailed preview byte-for-byte.

| Preview property | Result |
| --- | --- |
| Upstream / AI status | PARTIAL / PREVIEW |
| Mode | `selected-source` |
| Selected facts | 100 |
| Selected source excerpts | 78 of the configured maximum 100 |
| Context bytes | 173,012 |
| Context SHA-256 | `cd14b622208767321e1694d21878f75f1f6f9a039c8111393807a54080e8cdd5` |
| Truncated | Yes |
| Excerpts marked truncated | 2 |
| Excerpts marked redacted | 0 |
| Sum of selected excerpt byte sizes | 53,082 |
| Preview limits | max context 174,080 bytes; max provider request 524,288 bytes; max excerpt 4,096 bytes; max excerpts 100; max output tokens 2,048 |

The preview reports fact-context truncation, omission of an overlapping excerpt, per-excerpt truncation, and total request-size truncation. A zero redaction count is not evidence that the source contains no sensitive information; heuristic redaction is incomplete.

The metadata-only and inspectable previews above used different effective context budgets and produced different digests. They are separate preview configurations, not two views of one identical payload.

## Selected-context coverage review

The table distinguishes source excerpts actually selected from declarations that appear only in the selected facts. “Partial” means that the preview exposes some relevant material, but the selected excerpt set or excerpt boundaries do not support interpreting all behavior in that area. It is not a judgment about the analyzer's complete local findings.

| Area | Selected preview material | Assessment before AI |
| --- | --- | --- |
| Blog article display | `src/Controller/BlogController.php:29-37`; route/method metadata also selected | Partial. A controller method is present, but the blog detail CMS resolver and broader page-loading path are not selected as source excerpts. |
| Blog search | `src/Controller/BlogSearchController.php:32-47` and `:52-65` | Good for the selected controller path. It does not by itself establish the full storefront workflow or runtime route availability. |
| Product suggestion decoration | `src/Content/SalesChannel/Suggest/ProductSuggestDecorated.php:48`; service declaration excerpt in `src/Resources/config/services.xml:169-172` | Partial. The `enableSearchBox` access condition and decoration declaration are visible, but the implementation branch/body is not selected as a complete excerpt. |
| `enableSearchBox` configuration condition | The access key is present in selected context; configuration XML declaration is not among selected excerpts | Partial. The access condition is visible; the field's label, type, and declared default are not supplied as selected source. No effective value is known. |
| Store API | `src/Controller/StoreApi/BlogController.php:32-75` | Good for the selected method implementation and declaration. This does not prove a running Store API endpoint or effective registration. |
| CMS integration | `src/Content/Cms/DataResolver/CmsSlotsDataResolverExtension.php:15-64`, `src/Content/Extension/CmsPageExtension.php:12-25` | Partial. Generic CMS extension/resolver material is present, but the blog detail CMS resolver is not selected. |
| SEO URL generation | `src/Content/Blog/BlogSeoUrlListener.php:20-27`; `src/Storefront/Framework/Seo/SeoUrlRoute/SeoUrlUpdateListener.php:34,39-46` | Good for these selected declarations and method fragments; not proof of effective SEO URL generation. |
| Sitemap integration | Sitemap provider identity/tag appears in selected fact context; `BlogUrlProvider` implementation source excerpt is absent | Partial. AI could repeat the declaration but would lack the selected implementation needed to explain its URL behavior. |
| Cache invalidation | `src/Subscriber/BlogCacheInvalidSubscriber.php:59-66,100-103,108-111,116-121,126-131,201` | Good for several selected handler fragments. The separate `src/Content/Blog/Subscriber/BlogSubscriber.php` excerpt is truncated at line 161 of its original range through 237. |
| Database migrations | Migration declarations and source ranges for the migration family are selected; `Migration1649322718CreateCmsPageForBlogEntries.php:18-146` of original range `18-224` is truncated | Partial. Many declarations are represented, but the CMS-page migration is incomplete and general fact-context truncation remains. The current database state is not supplied. |
| Plugin lifecycle | A `src/Util/Lifecycle.php:36` excerpt is selected; the plugin class implementation `src/WerklOpenBlogware.php` is not selected | Insufficient for interpreting lifecycle overrides or their effects. The helper excerpt must not be treated as proof of which lifecycle methods execute. |

The selected source set contains direct excerpts for controllers, search, Store API, CMS extension/resolver code, SEO listeners, cache handlers, the product-suggest conditional, services, and migrations. It does **not** contain the complete implementation context for all those areas. Selected fact IDs can retain declaration-level records even when their corresponding implementation body is omitted; those facts must not be presented as if the body was supplied to the model.

## Static-versus-AI evaluation matrix

The static side is available from the generated reports. The AI column is deliberately unscored because no provider response exists.

| Criterion | Static baseline | AI evaluation |
| --- | --- | --- |
| Functional understanding | Deterministic capabilities and declared integration records are present; report status is PARTIAL. | Not evaluated — no provider request. |
| Business conditions | The literal `enableSearchBox` access is statically identified. Preview includes its condition line, not a complete surrounding implementation. | Not evaluated. |
| Integration understanding | Facts and deterministic relationships cover selected routes, services, subscribers, configuration access, migrations, DAL and lifecycle declarations. | Not evaluated. |
| Evidence accuracy | Direct facts are traceable through the reports' evidence registry. Preview records selected fact IDs and excerpt mappings. | Not evaluated; citation correctness requires reviewing every substantive model claim against the supplied excerpts and fact records. |
| Additional value | Static reports provide declarations and deterministic groupings, not business-purpose reconstruction. | Not evaluated. |
| QA usefulness | v7 contains 100 manual recommendations and reports 98 omissions. Recommendations are not executed tests. | Not evaluated. |
| Hallucinations | Not applicable to static output; unsupported runtime claims remain outside the static contract. | Not evaluated. |
| Coverage | Partial analysis and QA truncation are explicit. Selected AI context is also truncated. | Provider response and its omissions are unavailable. |

No AI interpretation quality verdict can be inferred from preview quality. A preview only establishes what context would be supplied.

## Procedure for the authorized live evaluation

Before a future request, the owner must review the detailed sanitized context and explicitly authorize one request with a chosen model and limits. Credentials must be supplied locally through the environment and must not be pasted into chat or committed. The request must not be retried automatically.

After authorization, record the exact model and configured limits, context digest, elapsed time, exit code, report statuses, and provider token usage only when independently returned. Generate the JSON report once, then render Markdown from that same report/response without another provider call. Validate the complete JSON report against the active v6 schema. Preserve any incomplete or failed response as the result; do not retry.

For every substantive AI statement, compare the claim with its cited fact IDs and excerpt IDs/ranges. Classify it as supported, partially supported, missing, unsupported, or not supplied in context. Evaluate purpose, conditions, relationships, configuration dependence, observed operations, unknowns, and added value separately. Valid reference identifiers alone do not prove a claim is correct.

## Recommendations for a future summary report

The proposed readable summary should group evidence into: extension overview; functional summary; affected Shopware areas; integration points; configuration and data model; recommended manual checks; unknowns and limitations; and a technical evidence appendix. Keep source facts, deterministic semantic descriptions, any provider-generated interpretations, and manual QA recommendations visibly separate.

Group repetitive QA recommendations only when they share an explicitly supported declaration or verification objective. Retain the union of exact fact/evidence references and show omitted counts. Do not merge unrelated handlers merely because they share a class, file, or naming pattern. For OpenBlogware, put the product-suggest condition, Store API controller, CMS integration, SEO listeners, sitemap declaration, cache handlers, and migration family in distinct functional groups until an evidenced relationship justifies a stronger grouping.

The source-context truncations above make it especially important for a future summary to label incomplete implementation coverage and avoid describing missing selected source as absence of functionality.

## Limitations

- This document records preparation only; it is not an AI evaluation result.
- Context selection is bounded and deterministic for the recorded configuration, but this run is explicitly truncated.
- Heuristic redaction cannot guarantee removal of all sensitive material.
- Static declarations do not establish runtime route registration, service instantiation, event dispatch, effective configuration, migration state, compatibility, or business outcome.
- No Shopware installation or runtime was used; no source code or target dependencies were executed or installed.
- No new detectors, report contracts, or schemas were introduced.
