# Architecture

## Source scan and AST boundary

The platform-neutral `SourceScanner` walks a canonical local directory, rejects symlinks and special files, filters unsupported and excluded entries, and stores each accepted file's read bytes with its metadata. Its SHA-256 digest, line count, and subsequent PHP parse all derive from that same in-memory byte snapshot.

The index includes relative paths, types, sizes, digests, line counts, processing states, and scan issues. Bounds are configurable for tests and default to 10,000 visited entries, 1,000 indexed files, 1 MiB per file, 32 MiB total, and 32 directory levels.

`PhpAstAnalyzer` parses only PHP. It extracts declared namespaces and symbols, relationships, methods, functions, attributes, control-flow conditions, and statically named calls. Dynamic call names remain unresolved. It does not infer business purpose. Parse errors are local to their files.

Each fact has a stable identifier and an evidence item with a relative path, source line range, and digest. `EvidenceValidator` checks that evidence belongs to the source index and that fact links resolve. Report output contains metadata and facts, never whole source files.

## Report and platform seams

The CLI emits report schema `2.0.0` at stage `SOURCE_INDEX`; schema `1.0.0` remains unchanged. `COMPLETE` means the declared scan policy and PHP extraction finished, not that business behavior is fully understood. `PARTIAL` indicates useful results with limits or parse/read failures. `NOT_ANALYZED` means no supported source file was indexed.

Platform-specific interpretation belongs behind future analyzer boundaries. Static analysis works without AI. Any future AI feature must require explicit user authorization before sending selected source to a provider.
