# EL-005B-VALIDATION-001 — controlled provider evaluation

**Verdict: PARTIAL.** One completed real-provider evaluation produced useful, evidence-linked interpretation, but the selected context was truncated and the model omitted a known unresolved declaration. Earlier POST attempts also had execution and completion failures. This record preserves the evaluation result; it does not authorize or request another provider call.

## Evaluation setup

- Fixture: `fixtures/shopware/SyntheticIntegration` (synthetic Shopware fixture only).
- Fixture fingerprint: `7dcff892d2956f229f16557758a6a60efe9fee64df11bea2b6041c42b36f03cc`.
- Context mode: `selected-source`.
- Prepared evaluation limits: maximum request size 524,288 bytes, maximum 100 excerpts, and maximum output 2,048 tokens. The final successful diagnostic invocation used an explicitly increased output-token limit of 16,384 after the 2,048-token attempt returned `INCOMPLETE_RESPONSE`; it was therefore an evaluation-parameter deviation, not the originally prepared exact invocation. The actual serialized request byte count was not retained.
- Offline preview digest: `feca6b8952486091b2db63e42537be5ee1f653c18bfe5bf6f4c11830a844a887`.
- Preview context: 72,291 bytes; 100 selected facts; 51 excerpts; truncation was reported at the 100-fact cap.
- Model identifier recorded by the client: `gpt-6.1-terra`.
- Successful request result: exit code 0; overall and upstream status `PARTIAL`; AI status `PARTIAL`; 11 observations and 4 unknowns; schema 6.0.0 validation succeeded.
- Successful response usage reported by the provider: 23,790 input, 3,264 output, 70 reasoning, 27,054 total tokens. Elapsed time recorded: approximately 36.2 seconds.
- Successful request timeout setting: unavailable in the retained evaluation records. Reasoning configuration/effort: unavailable; the reported 70 reasoning tokens do not establish which effort setting was used.

## Findings and review

The fixture statically declares two HTTP route methods, an event subscription and handler, a console command and method, a scheduled task and handler, a SystemConfig access, a migration, DAL definition and extension declarations, lifecycle methods, and service decoration. These are expected direct/static findings, not runtime guarantees.

All 11 substantive AI observations were checked against the supplied preview. Their cited fact and excerpt identifiers existed and the cited material was reviewed. The interpretation accurately described the controller's visible empty-ID early return and the other branch's repository `search($id)` call, while avoiding a claim that the repository property had a proven class type. It raised a visible migration SQL/table/entity naming mismatch as a question rather than asserting database state. No materially unsupported runtime, database, compatibility, or business outcome claim was found. Some prose could have stated more clearly that the migration text is a static SQL declaration and does not prove that a table was created.

The model did not discuss the source-side unresolved `DYNAMIC_DAL_ENTITY_NAME` declaration at `src/Data/RecordExtension.php:9`. That omission is material to completeness, especially because the preview was truncated. Some fixture source outside the selected excerpts was unavailable to the model. The successful result is therefore not a complete account of the fixture.

## Prior unsuccessful attempts and execution limits

Before the successful run, there were unsuccessful attempts:

1. A container-side request returned `TRANSPORT_ERROR`; later DNS diagnostics from that environment failed. Whether the provider received that POST is unknown.
2. One local CLI run returned exit code 3 because the Composer autoloader path was unavailable. No provider request was made by that run.
3. A local request with a 30-second timeout did not complete successfully. Provider receipt and usage are unknown.
4. A 60-second run with 2,048 output tokens returned `INCOMPLETE_RESPONSE`. It did not yield an accepted complete interpretation; provider receipt and usage details were not retained.

The owner separately observed an unauthenticated `GET /v1/models` returning HTTP 401 in about 0.85 seconds. This established network reachability from the owner's host, not successful authentication or completion of a Responses API POST. Earlier attempt usage and any associated charges are unavailable; they must not be inferred. No retry is part of this evaluation record.

## Known and unavailable information

Confirmed values above are limited to the captured successful client report, preview metadata, and the synthetic fixture. Per-attempt provider receipt, usage, and cost for failed requests are unavailable. The exact server-side processing duration and any billing for unsuccessful attempts are also unavailable. The provider response itself is not published here.

## Acceptance assessment

Evidence attribution passed for the successful response. Fabricated evidence references and material unsupported runtime claims were not observed. Interpretation usefulness was positive for visible control flow and for flagging the migration declaration mismatch. Coverage is incomplete because context truncation was reported, one unresolved declaration was omitted, and the exact behavior of unsuccessful POST attempts is unavailable. The result remains **PARTIAL** and supports manual review of AI output rather than treating it as verified behavior.
