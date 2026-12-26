# Architecture

## Source scan and AST boundary

The platform-neutral `SourceScanner` walks a canonical local directory, rejects symlinks and special files, filters unsupported and excluded entries, and stores each accepted file's read bytes with its metadata. Its SHA-256 digest, line count, and subsequent PHP parse all derive from that same in-memory byte snapshot.

The index includes relative paths, types, sizes, digests, line counts, processing states, and scan issues. Bounds are configurable for tests and default to 10,000 visited entries, 1,000 indexed files, 1 MiB per file, 32 MiB total, 32 directory levels, 10,000 facts, and 10,000 unresolved references. Directory names are collected only up to the remaining visit budget plus one overflow lookahead; if a directory exceeds its remaining budget, none of its entries are partially indexed.

`PhpAstAnalyzer` parses only PHP. It extracts fully qualified declarations, imports and aliases, relationships, methods, functions, attributes with their declaration owner, control-flow conditions, and statically named calls. Each static name records its source spelling and resolved spelling. Namespaced unqualified function calls that may fall back to a global function remain explicitly ambiguous. First-class callable syntax is reported as a callable reference, never as an invoked function. NameResolver errors discard facts from that file and make the result partial. Invalid UTF-8 PHP files are indexed by digest but not parsed.

Each fact has a stable identifier and an evidence item with a relative path, source line range, and digest. `EvidenceValidator` checks identifier formats and uniqueness, index membership, matching digests, valid line ranges, unresolved references, and fact links. `ReportIntegrityValidator` also checks coverage counts, status consistency, and the empty-result requirements for `NOT_ANALYZED`. Report output contains metadata and facts, never whole source files.

The requested root may itself be a symbolic link; it is resolved once and the resulting canonical directory becomes the scan root. Links encountered below that root are excluded. Open-file identity and canonical path checks detect some concurrent changes, but the scanner does not provide an atomic filesystem snapshot or isolation from concurrent replacement.

## Report and platform seams

The CLI emits report schema `3.0.0` with `--platform=auto` by default. Schemas `1.0.0` and `2.0.0` remain unchanged. Platform interpretation lives in `src/Platform/Shopware/` and consumes the indexed byte snapshots plus PHP syntax trees built from those snapshots; it never rereads target files or loads Shopware runtime classes. Auto mode invokes the Shopware adapter when Composer or PHP inheritance provides a Shopware indicator. `--platform=shopware` forces the adapter; `--platform=none` emits source-only data.

The Shopware adapter statically reads Composer metadata, common `services.xml` declarations, event subscriber maps, and `Resources/config/config.xml`. PHP/YAML service configuration is inventory-only. XML DTD/entity declarations are rejected; parsing disables network access and never loads schemas. Declarations do not imply successful runtime installation, service instantiation, effective setting values, or event execution.

`COMPLETE` means the declared static subset completed within policy, not that business behavior is fully understood. `PARTIAL` indicates useful results with limits, malformed input, or unsupported constructs. `NOT_ANALYZED` means no supported source file was indexed.

Platform-specific interpretation belongs behind future analyzer boundaries. Static analysis works without AI. Any future AI feature must require explicit user authorization before sending selected source to a provider.
