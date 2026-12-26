# Architecture

## EL-002 boundary

This foundation separates a Symfony Console entry point from a platform-neutral report model. `ApplicationFactory` wires the CLI command and JSON renderer. `Report` owns the initial serialized report shape, while `AnalysisStatus` provides the explicit `NOT_ANALYZED` state.

The `analyze` command currently accepts a target string as report context. It does not inspect the path, read files, or run extension code. Shopware files in `fixtures/` are illustrative synthetic inputs only.

## Intended component seams

Future work may add a safe source scanner and index, platform adapters, evidence records, optional semantic intelligence, report generation, and QA scenario recommendations. Those components are not implemented here. Platform-specific interpretation belongs behind adapter boundaries and must not become a dependency of the core report contract.

Static analysis is intended to work without AI. Any future AI feature must require explicit user authorization before sending selected source to a provider.
