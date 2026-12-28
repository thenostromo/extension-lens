# EL-011 — OpenBlogware AI Interpretation Evaluation

## Status

**Evaluation verdict: PARTIAL.** Static report and context preparation are complete. One owner-authorized provider request was attempted, but ExtensionLens returned `INCOMPLETE_RESPONSE` and no validated AI observations or unknowns. This is a provider-response completion failure, not an AI interpretation that can be scored. The selected context was also partial/truncated; that is a separate limitation and does not by itself explain the response failure.

## Target and safety boundary

| Item | Value |
| --- | --- |
| Extension | OpenBlogware 5.5.0 |
| Repository | <https://github.com/Werkstattl/OpenBlogware> |
| Immutable commit | `e829cfd39bcf4e366ecb67c8c0b03e33c3fecb14` |
| Snapshot tag | `5.5.0` |
| Source scope | Repository root; ExtensionLens scanner exclusions and configured limits apply |
| Target execution / dependency installation | None |
| Provider requests | Exactly one authorized request attempt; no retry |

The immutable checkout was analyzed locally. ExtensionLens did not install target dependencies or execute target code. The detailed preview contains sanitized source excerpts, so it remains a local inspection artifact and is not committed here. This document records its digest, limits, selected paths and ranges without reproducing excerpt bodies. The private v6 failure report and its Markdown rendering also remain outside the repository; the raw provider response and credential were not retained or published.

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
  --semantic=ai --ai-provider=openai --ai-model="$AI_MODEL" \
  --ai-context=selected-source --ai-preview
```

The initial metadata-only preview used a placeholder model. It returned upstream `PARTIAL`, AI `PREVIEW`; 12 selected facts, 6 excerpts, 9,863 context bytes; digest `1a0a64356b9b5ee72828052beade6937e738d148cbea54abad2549d00b40560a`; context marked truncated. No credentials were required and no provider was contacted. The preview metadata says unresolved declarations were omitted to stay within the request-size limit.

### Inspectable selected-source preview

```bash
php /path/to/extension-lens/bin/extension-lens analyze . \
  --semantic=ai --ai-provider=openai --ai-model="$AI_MODEL" \
  --ai-context=selected-source --ai-preview --ai-preview-context \
  --ai-max-request-bytes=524288 --ai-max-excerpts=100 \
  > /tmp/openblogware-ai-preview.json
```

This command emits source excerpts and must be treated as potentially sensitive. Inspect the sanitized context locally before any authorization to transmit it. Reproduction on the same target and options matched the prepared detailed preview byte-for-byte.

The final-model preview used the model read locally from `AI_MODEL` in `.env` (recorded in the private run report as `gpt-6.1-terra`). Its context digest matched the prepared baseline exactly. The request used the same selected-source context and limits shown below.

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

The metadata-only and inspectable previews above used different effective context budgets and produced different digests. They are separate preview configurations, not two views of one identical payload. A local heuristic scan found no private-key block, Authorization header with a credential, common provider-token prefix, or quoted credential-assignment candidate in the selected context. This is a limited pattern check; redaction count was zero and neither result guarantees that all sensitive material is absent.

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

## Single live request result

| Item | Result |
| --- | --- |
| Model | `gpt-6.1-terra`, read from local `.env`; no model substitution |
| Request count | One; no retry |
| Context mode / digest | `selected-source` / `cd14b622208767321e1694d21878f75f1f6f9a039c8111393807a54080e8cdd5` |
| Request limits | 524,288 bytes; 100 excerpts; 2,048 output tokens |
| Temporary transport override | 180 seconds in local checkout only; restored after the attempt; no source change committed |
| CLI exit code | 4 |
| v6 overall / upstream / AI status | PARTIAL / PARTIAL / FAILED |
| Safe error code | `INCOMPLETE_RESPONSE` |
| Transmission attempted | Yes |
| Whole CLI elapsed time | 36.707 seconds; a provider-only duration was not separately measured |
| Token usage | 50,780 input; 2,048 output; 52,828 total, captured from the API usage object |
| Validated observations / unknowns | 0 / 0 |
| v6 JSON Schema | Valid |
| Markdown | Rendered from the exact failed v6 JSON report; no second provider call |

The CLI's adapter did not retain the raw response or completion details. The output-token usage reached the configured 2,048-token limit, which is consistent with a response cut at the output limit, but the available report does not prove that was the provider's exact completion reason. The failure must therefore be recorded as `INCOMPLETE_RESPONSE`, without converting it into a hallucination, evidence-attribution, or missing-source finding.

The local run used a temporary 180-second setting in `OpenAiProvider` and raised `NativeHttpTransport`'s local maximum from 60 to 180 seconds. The PHP cURL extension was available, so the transport's total cURL timeout applied. Both source files were restored byte-for-byte; the override is not part of PR #17.

Before that single transmitted request, a local configuration trial exited with code 4 / `TRANSPORT_CONFIGURATION` because only the provider timeout had been raised while the transport still rejected values above 60 seconds. Its report recorded `transmission.attempted=false`; it did not enter HTTP transport and is not counted as a provider request. The corrected temporary override was applied only after owner approval.

## Static-versus-AI evaluation matrix

The static side is available from the generated reports. The AI column is deliberately unscored because no provider response exists.

| Criterion | Static baseline | AI evaluation |
| --- | --- | --- |
| Functional understanding | Deterministic capabilities and declared integration records are present; report status is PARTIAL. | Not scorable: no validated AI observations. |
| Business conditions | The literal `enableSearchBox` access is statically identified. Preview includes its condition line, not a complete surrounding implementation. | Not scorable: no validated AI observations. |
| Integration understanding | Facts and deterministic relationships cover selected routes, services, subscribers, configuration access, migrations, DAL and lifecycle declarations. | Not scorable: response did not yield a validated interpretation. |
| Evidence accuracy | Direct facts are traceable through the reports' evidence registry. Preview records selected fact IDs and excerpt mappings. | Not scorable: there are no AI claims to inspect or attribute. |
| Additional value | Static reports provide declarations and deterministic groupings, not business-purpose reconstruction. | No additional value was produced by this failed response. |
| QA usefulness | v7 contains 100 manual recommendations and reports 98 omissions. Recommendations are not executed tests. | Not scorable: no AI observations to assess for manual-check value. |
| Hallucinations | Not applicable to static output; unsupported runtime claims remain outside the static contract. | No claims were emitted; hallucination rate is not measurable. |
| Coverage | Partial analysis and QA truncation are explicit. Selected AI context is also truncated. | Context limitations are known, but interpretation coverage is unavailable because the response failed. |

The response failure and source-context omissions are distinct. Context omissions were present in the preview; `INCOMPLETE_RESPONSE` came from the provider adapter's completion/shape check. The raw response details needed to attribute that failure more precisely were not retained. No automatic retry was made.

## Evidence review and next evaluation recommendation

There were no substantive AI statements in this run, so there were no AI citations to verify and no source-versus-model claim matrix can be scored. The v6 failure report preserves all upstream static and deterministic semantic findings. The local Markdown was rendered from that same JSON.

The 2,048 output-token ceiling was reached. A future evaluation should consider a higher output limit within the supported API range and a separately authorized single request. This is a recommendation only; no retry or second request is authorized by this report. For any future successful response, inspect every claim against the cited fact IDs and excerpt IDs/ranges. Classify claims as supported, partially supported, missing, unsupported, or not supplied in context; evaluate purpose, conditions, relationships, configuration dependence, observed operations, unknowns, and added value separately. Valid identifiers alone do not prove correctness.

## Recommendations for a future summary report

The proposed readable summary should group evidence into: extension overview; functional summary; affected Shopware areas; integration points; configuration and data model; recommended manual checks; unknowns and limitations; and a technical evidence appendix. Keep source facts, deterministic semantic descriptions, any provider-generated interpretations, and manual QA recommendations visibly separate.

Group repetitive QA recommendations only when they share an explicitly supported declaration or verification objective. Retain the union of exact fact/evidence references and show omitted counts. Do not merge unrelated handlers merely because they share a class, file, or naming pattern. For OpenBlogware, put the product-suggest condition, Store API controller, CMS integration, SEO listeners, sitemap declaration, cache handlers, and migration family in distinct functional groups until an evidenced relationship justifies a stronger grouping.

The source-context truncations above make it especially important for a future summary to label incomplete implementation coverage and avoid describing missing selected source as absence of functionality.

## Limitations

- The one provider attempt failed before producing validated observations; the static MVP remains separately assessable.
- Context selection is bounded and deterministic for the recorded configuration, but this run is explicitly truncated.
- Heuristic redaction cannot guarantee removal of all sensitive material.
- Static declarations do not establish runtime route registration, service instantiation, event dispatch, effective configuration, migration state, compatibility, or business outcome.
- No Shopware installation or runtime was used; no source code or target dependencies were executed or installed.
- No new detectors, report contracts, or schemas were introduced.
