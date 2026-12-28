# ExtensionLens report contract 5.0.1

**Status: accepted and frozen.**

Contract 5.0.1 is the active static semantic report emitted by `--semantic=static`. It retains the contract 5.0.0 record model and intended status semantics. Its schema is `docs/schemas/report-v5.0.1.schema.json` with the unique ID `https://extension-lens.dev/schemas/report-v5.0.1.schema.json`.

This patch revision corrects the `COMPLETE` conditional in the historical 5.0.0 schema. In 5.0.0, `required: ["status"]` was incorrectly placed inside `analysis.properties`; as an array-valued property schema, it is invalid JSON Schema and does not correctly express the intended conditional requirement. In 5.0.1, `required` is a sibling of `properties` within the `analysis` schema. The condition otherwise retains its intended rule: semantic `COMPLETE` may not accompany overall `PARTIAL` analysis.

The 5.0.0 contract and schema remain unchanged as historical artifacts. Reports carrying `schema_version: 5.0.0` remain historical v5.0.0 documents and should be validated with `report-v5.schema.json`. Newly generated static semantic reports use 5.0.1. The default CLI report remains v4.0.0; AI reports remain v6.0.0.

See the original [5.0.0 contract](report-contract-v5.md) for the full semantic record definitions and boundaries. No new analysis features are introduced by this patch revision.
