# ADR 0018: Deterministic balanced QA scenario selection

- Status: Proposed
- Date: 2026-12-28

## Context

The QA generator previously sorted every retained candidate alphabetically by category, title, and ID, then took the first configured number. A high-volume early category could therefore occupy the entire output. The fixed 1,000-object intermediate bound could also prevent later rule groups from entering the final candidate set.

Contract 7.0.1 and its schema are accepted and frozen. This decision changes only which existing recommendations are selected; it adds no report fields, categories, detector rules, IDs, or reference semantics.

## Decision

Use a documented category order and round-robin final selection. Take one candidate from each eligible category per round. If a category has no further candidate, its unused share is redistributed to categories with remaining candidates. Then group the selected output by category order and sort within each category by title and stable scenario ID. The order is a deterministic tie-breaker and does not communicate severity or risk.

Keep the retained intermediate scenario-object limit at 1,000. Once full, admit a candidate from an underrepresented category by replacing one retained candidate from a largest category; count each displaced candidate as omitted. A candidate from a category that is not underrepresented is omitted at this bound. Keep identity tracking bounded to 10,000 keys; beyond this point, report a limitation that duplicate accounting may be inexact.

All omission counters continue to satisfy `candidate_count = scenario_count + omitted_count`, and any omitted candidate makes QA coverage `PARTIAL`. The configured final scenario range stays 1–1,000 with a default of 100.

## Consequences

- When the output limit permits, every category with an eligible candidate can appear even if an earlier category is much larger.
- Output capacity is redistributed when a category has fewer candidates than other categories.
- If all eligible candidates fit within both bounds, none is omitted to enforce equal category counts.
- Intermediate object retention and identity tracking stay bounded; exact unique-candidate totals are not promised beyond the deduplication boundary.
- The stable category order is not a priority judgment. Upstream coverage still limits what can be proposed.

## Verification

Synthetic regressions cover uneven category sizes, output limits, duplicate IDs, more than 1,000 competing candidates, later service-category representation, exact count relationships, and deterministic serialized output. Real-world validation uses the original EL-007 immutable snapshots and checks source fingerprints before comparing category distributions.
