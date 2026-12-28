# ADR 0020: Functional summary presentation

- **Status:** Accepted
- **Date:** 2026-12-28

## Context

The detailed Markdown view is useful for source review but can be difficult to scan when a report contains hundreds of platform facts and QA scenarios. Developers need a compact view that retains important integration declarations and links back to the existing report records.

This is a presentation problem. The summary must not change accepted JSON report contracts, repeat analysis, read source files, or introduce claims that do not exist in validated report data.

## Decision

Add an opt-in `--view=summary` for Markdown output. The default remains the existing detailed Markdown renderer. Summary view accepts static v4 and v5 reports and v7 QA wrappers; it rejects AI mode in this phase. JSON serialization and all report contracts remain unchanged.

The summary uses these presentation sections: extension overview, analysis coverage, areas with declared integrations, functional summary, integration points, configuration, data model, lifecycle, recommended checks, unknowns and limitations, and an evidence appendix.

Grouping rules:

1. Direct platform records are grouped under their existing technical area. The renderer does not derive new relationships from names or file proximity.
2. Deterministic semantic capabilities remain a distinct derived layer and are labeled as interpretations of direct facts.
3. QA scenarios are grouped by category and verification objective. Component-specific wording does not collapse: each distinct verification question remains visible, while shared prerequisites and steps are shown once and differing scenario-specific instructions are identified.
4. Groups are ordered by stable source-independent keys. Categories are labels, not severity or risk rankings.
5. Decorators and selected integration service declarations are surfaced ahead of ordinary service inventory when the display limit is reached.

Compact `F...` and `Q...` presentation labels resolve to original fact and QA scenario IDs in the appendix. `U...` labels resolve to original report-local unresolved locators independently of fact references. Direct fact references are emitted only when the fact and its evidence record are present. Migration declarations and nested DAL fields retain their source fact links. The renderer uses fixed display caps and reports omitted findings and references rather than silently presenting a complete inventory.

## Consequences

- The summary is shorter and puts semantic capabilities, service decoration, configuration, DAL, and manual checks near the top.
- The detailed Markdown and JSON views remain available for complete supported-record inspection.
- A summary may omit individual records when its display cap is reached. The output shows omission counts; users should open the detailed report or JSON for full records.
- QA grouping reduces repeated wording while retaining all distinct verification questions, shared safety guidance, and bounded scenario-specific details. Omitted details are counted and the original scenario labels remain available.
- Semantic observations linked to validated platform integration facts are prioritized within the existing per-category presentation bound; the renderer introduces no new facts or capabilities.
- Category labels and descriptions remain constrained to existing validated report data. The renderer does not claim effective routes, runtime registration, compatibility, database state, or complete business behavior.
- The report is deterministic for the same validated report data and renderer version.

## Alternatives considered

- **Replace detailed Markdown:** rejected because users still need the complete existing presentation.
- **Group every scenario in a category regardless of objective:** rejected because distinct verification questions must remain distinguishable.
- **Create a new JSON contract:** rejected because the summary is a rendering choice, not a new analysis model.
