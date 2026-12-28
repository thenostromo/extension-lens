# ADR 0017: Correct schema defects with patch-level report revisions

- Status: Accepted
- Date: 2026-12-28

## Context

The frozen v5.0.0 schema has an invalid conditional schema structure. In `allOf[5].then.properties.analysis.properties`, it places `required: ["status"]` alongside the `status` property schema. The array value is invalid where each `properties` value must itself be a schema; the frozen document fails Draft 2020-12 meta-schema validation. The intended conditional requirement is therefore not correctly expressed, and an instance-only PARTIAL check does not establish that the COMPLETE semantic branch is valid. Frozen v7.0.0 references that v5.0.0 schema through `upstream_report.oneOf`.

Accepted schemas are immutable. Rewriting v5.0.0 or v7.0.0 would make already-published schema identities change meaning and would invalidate historical verification.

## Decision

Publish patch revisions with distinct files and schema IDs:

- Contract/schema 5.0.1 corrects the misplaced `required` keyword and otherwise retains the intended semantics.
- Contract/schema 7.0.1 references v4.0.0, v5.0.1, and v6.0.0 locally. It does not depend on the defective historical v5.0.0 schema.

The CLI emits v4.0.0 by default, v5.0.1 for static semantic mode, v6.0.0 for AI mode, and v7.0.1 for QA mode. Older report documents remain historical and readable where the presentation layer already supports them. The QA wrapper continues preserving the exact selected upstream report.

The quality pipeline validates active schema documents against the Draft 2020-12 meta-schema using a pinned local development validator and verifies the active reference graph without network access. Runtime report validation uses the project’s PHP JSON Schema validator with local registered schemas. Known historical defects are reported separately instead of being silently rewritten or described as valid.

## Consequences

- Frozen files 1.0.0–7.0.0 retain their original bytes.
- Complete v5 semantic reports are checked against the corrected conditional.
- Active v7 QA validation no longer reaches the known-defective v5 schema.
- Historical v5.0.0 and v7.0.0 reports remain identifiable and can still be checked with their historical schemas, with the documented v5.0.0 limitation.
- Schema tooling has a Python `jsonschema` development dependency pinned in CI; validation itself resolves schema references only from local files.

## Verification

The schema pipeline checks the active v1, v2, v3, v4, v5.0.1, v6, and v7.0.1 documents against Draft 2020-12 and traverses their local references. Serialized CLI reports exercise complete, partial, and not-analyzed paths, and QA wrappers use v4, v5.0.1, and v6 upstream inputs. No target code or real provider is used.
