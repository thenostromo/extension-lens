# Architecture

## Source scan and AST boundary

The platform-neutral `SourceScanner` walks a canonical local directory, rejects symlinks and special files, filters unsupported and excluded entries, and stores each accepted file's read bytes with its metadata. Its SHA-256 digest, line count, and subsequent PHP parse all derive from that same in-memory byte snapshot.

The index includes relative paths, types, sizes, digests, line counts, processing states, and scan issues. Bounds are configurable for tests and default to 10,000 visited entries, 1,000 indexed files, 1 MiB per file, 32 MiB total, 32 directory levels, 10,000 facts, and 10,000 unresolved references. Directory names are collected only up to the remaining visit budget plus one overflow lookahead; if a directory exceeds its remaining budget, none of its entries are partially indexed.

`PhpAstAnalyzer` parses only PHP. It extracts fully qualified declarations, imports and aliases, relationships, methods, functions, attributes with their declaration owner, control-flow conditions, and statically named calls. Each static name records its source spelling and resolved spelling. Namespaced unqualified function calls that may fall back to a global function remain explicitly ambiguous. First-class callable syntax is reported as a callable reference, never as an invoked function. NameResolver errors discard facts from that file and make the result partial. Invalid UTF-8 PHP files are indexed by digest but not parsed.

Each fact has a stable identifier and an evidence item with a relative path, source line range, and digest. `EvidenceValidator` checks identifier formats and uniqueness, index membership, matching digests, valid line ranges, unresolved references, and fact links. `ReportIntegrityValidator` also checks coverage counts, status consistency, and the empty-result requirements for `NOT_ANALYZED`. Report output contains metadata and facts, never whole source files.

The requested root may itself be a symbolic link; it is resolved once and the resulting canonical directory becomes the scan root. Links encountered below that root are excluded. Open-file identity and canonical path checks detect some concurrent changes, but the scanner does not provide an atomic filesystem snapshot or isolation from concurrent replacement.

## Report and platform seams

The CLI emits report schema `3.0.0` with `--platform=auto` by default. Schemas `1.0.0` and `2.0.0` remain unchanged. Platform interpretation lives in `src/Platform/Shopware/` and consumes the indexed byte snapshots plus PHP syntax trees built from those snapshots; it never rereads target files or loads Shopware runtime classes. Auto mode invokes the Shopware adapter when Composer or PHP inheritance provides a Shopware indicator. `--platform=shopware` forces the adapter; `--platform=none` emits source-only data.

`ShopwareAnalyzer` orchestrates dedicated platform detection, Composer metadata, XML service, event subscriber, plugin configuration, and SystemConfigService access analyzers. They consume the same indexed byte snapshots; PHP is parsed one file at a time and ASTs are not retained across the project. XML analyzers require the expected document root and direct configuration structure. UTF-16/32 input is rejected before parsing so DTD/entity checks cannot be bypassed through alternate encoding. Libxml networking is disabled, external resolution and substitution stay off, and no schema or DTD is fetched.

Service reports distinguish ordinary definitions, aliases, and factory declarations. A subscriber's PHP implementation fact, matching DI service declaration, and registration evidence from `kernel.event_subscriber` tags or applicable autoconfiguration settings are separate records. This evidence does not claim runtime container registration. Event maps accept literal strings, class `::class` names, own literal class constants, and literal handlers/priorities; dynamic, conditional, and external class constants remain unresolved. Shopware config reports field names, literal types, labels, and default presence while omitting default values. SystemConfigService access detection is restricted to supported methods called through explicitly typed class properties, including promoted properties, with literal keys.

Platform fact and unresolved records consume the remaining source-analysis budgets. Hitting either output cap produces `PARTIAL` and increments `coverage.platform_limit_issues`. Detection does not report `ABSENT` when source coverage is incomplete. Declarations do not imply successful runtime installation, service instantiation, effective setting values, or event execution.

`COMPLETE` means the declared static subset completed within policy, not that business behavior is fully understood. `PARTIAL` indicates useful results with limits, malformed input, or unsupported constructs. `NOT_ANALYZED` means no supported source file was indexed.

Platform-specific interpretation belongs behind future analyzer boundaries. Static analysis works without AI. Any future AI feature must require explicit user authorization before sending selected source to a provider.
