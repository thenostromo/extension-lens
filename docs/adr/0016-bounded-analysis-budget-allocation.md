# ADR 0016: Reserve bounded output capacity for platform analysis

- Status: Accepted
- Date: 2026-12-28

## Context

Generic PHP syntax facts and platform-specific findings share the report's global fact and unresolved-record ceilings. Processing generic facts first could consume both ceilings and leave the Shopware adapter with no capacity, even when indexed files contained useful platform declarations. Raising the global defaults would increase worst-case report and memory pressure without addressing the allocation imbalance.

## Decision

Keep the existing global ceilings and allocate stage quotas before analysis. When platform analysis is requested or may apply, generic PHP AST extraction receives 65% of the fact ceiling and 75% of the unresolved ceiling. The remainder is reserved for platform analysis. `--platform=none` disables the reservation and gives source extraction the full ceiling. A positive configured ceiling reserves at least one record; a zero ceiling remains zero.

Within the platform allocation, metadata/detection records have a 40% category cap, and service-origin facts and unresolved records each have a 25% category cap. These category caps are not additional allocations beyond the platform reservation. They limit their own categories; other platform categories share the remaining total capacity and can use capacity left unused under a category cap. The metadata stage runs before the other analyzers. The XML, YAML, and PHP service analyzers explicitly classify their unresolved records as service-origin, independent of diagnostic kind names. The policy is deterministic and does not add Shopware coupling to the generic AST analyzer. Platform analysis continues to receive the original global limits and computes its available capacity after source facts have been produced.

The scanner prioritizes a root `composer.json` while sorting the bounded root entry set, so a file-limit boundary is less likely to discard plugin identity and detection inputs. It does not expand the indexed-file limit or scan exclusions.

## Consequences

- Generic source analysis remains useful under the default budget and is no longer able to starve a requested platform pass.
- Source-only runs retain their previous full output ceiling.
- Metadata and detection records have room under platform saturation, and a service-heavy configuration cannot claim all platform capacity.
- Unused capacity is available to the later platform stage, but is not returned to generic AST extraction. Re-running or retaining ASTs to reclaim a quota would add work and memory without a bounded single-pass guarantee.
- The policy does not promise fairness among every non-service platform category. Those categories share the general pool; reaching a cap is reported as partial coverage.
- Facts are emitted with evidence together, and derived metadata is filtered to retained fact references. Semantic, AI-context, and QA layers continue consuming validated upstream reports, so their references remain constrained by those reports.
- Scanner truncation, generic output limits, platform output limits, and unsupported or unresolved declarations remain distinct limitations.

## Alternatives considered

1. Increase global defaults: rejected because it raises worst-case resource use and does not establish a meaningful stage boundary.
2. Run generic extraction twice with a larger quota if platform analysis leaves capacity unused: rejected because it requires duplicate parsing or AST retention and complicates deterministic accounting.
3. Give every platform detector a fixed independent quota: rejected because there are many categories and fixed quotas would strand capacity when categories are absent. This decision protects metadata and limits service declarations, with other categories sharing the remainder.

## Validation

Regression coverage verifies allocation arithmetic for normal, small, zero, and source-only budgets; platform evidence surviving generic saturation; service declarations competing with other platform findings; global ceilings and evidence links; deterministic output; and report/schema validity. Real-world revalidation uses the immutable EL-007 snapshots and records category coverage and output limits.

## Acceptance

Accepted after PR #12 review and the final service-origin unresolved-budget regression. The test verifies that XML, YAML, and PHP service diagnostics together cannot consume the entire platform unresolved allowance, while route diagnostics remain available, all global ceilings hold, and reaching the service category cap produces `PARTIAL` coverage.
