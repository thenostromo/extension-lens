# QA scenario selection

Static QA generation applies two bounded selection steps to evidence-backed candidates. It consumes only a validated report and does not change scenario identity, text, or references.

## Category order and output selection

The stable category order is:

1. `HTTP_ROUTE`
2. `EVENT_SUBSCRIBER`
3. `CONSOLE_COMMAND`
4. `SCHEDULED_TASK`
5. `CONFIGURATION`
6. `DATABASE_MIGRATION`
7. `DAL_INTEGRATION`
8. `PLUGIN_LIFECYCLE`
9. `SERVICE_DECLARATION`
10. `UNRESOLVED_DECLARATION`

Within each category, candidates are ordered by title and then stable scenario ID. Final selection takes one candidate from each non-empty category in the listed order, repeats that round until the output limit is reached, and then groups selected records by the same category order. When a category runs out, remaining slots flow to categories that still have candidates. If all candidates fit, all are kept. If the output limit is smaller than the number of eligible categories, the category order is the deterministic tie-breaker. This order is not a severity, security, business-risk, or upgrade-risk ranking.

## Intermediate bound

The generator retains at most 1,000 `QaScenario` objects and the configured output limit remains 1–1,000 (default 100). When intermediate storage is full, an incoming candidate from a smaller category may replace the last retained item from a currently largest category. The displaced item is counted as omitted. Other candidates that do not improve category representation are also counted as omitted. This keeps later rule groups eligible for representation without retaining an unbounded candidate list. Within a retained category, stable sorting occurs before final round-robin output selection.

Candidate identities are tracked in a bounded map of 10,000 keys. The generator also checks IDs among currently retained objects after that map fills. Beyond the identity-map boundary, previously omitted duplicates cannot always be distinguished from distinct candidates; coverage records this limitation rather than claiming exact global unique-candidate accounting. Every reported result still satisfies `candidate_count = scenario_count + omitted_count`. Any omission yields `PARTIAL` QA coverage.

No candidates are created to make category totals equal. A target with one eligible category remains represented by that category alone. The policy cannot represent categories without valid candidates, and upstream scanner, platform, malformed-input, unsupported-construction, and QA rule coverage limits remain in effect.

See [ADR 0018](adr/0018-balanced-qa-scenario-selection.md) for the selection decision.
