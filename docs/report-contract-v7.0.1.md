# ExtensionLens report contract 7.0.1

**Status: accepted and frozen.**

Contract 7.0.1 is the active opt-in QA wrapper emitted by `--qa=static`. It preserves the complete upstream v4.0.0, v5.0.1, or v6.0.0 report under `upstream_report` and adds the deterministic `qa` section. Its schema is `docs/schemas/report-v7.0.1.schema.json` with the unique ID `https://extension-lens.dev/schemas/report-v7.0.1.schema.json`.

The wrapper's `oneOf` references resolve locally to `report-v4.schema.json`, `report-v5.0.1.schema.json`, and `report-v6.schema.json`. It deliberately does not reference the defective historical `report-v5.schema.json` (contract 5.0.0). Contract 6.0.0 and its schema remain unchanged.

There are no QA model or rule changes in this patch revision. For QA coverage and safety semantics, see the accepted [7.0.0 contract](report-contract-v7.md). Reports carrying schema version 7.0.0 remain readable historical documents; newly generated QA wrappers use 7.0.1. Markdown renders both versions and the supported upstream revisions.

The [v7.0.1 static JSON example](examples/report-v7.0.1-qa-static.json) and [Markdown example](examples/report-v7.0.1-qa-static.md) are generated from the synthetic integration fixture. The [AI-composed v7.0.1 JSON and Markdown examples](examples/report-v7.0.1-qa-ai-mocked.json) use a deterministic fake provider and contain no real provider response.
