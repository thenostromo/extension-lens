# ADR 0003: Bound Local Scanning to a Canonical Root

- Status: Accepted
- Date: 2026-12-26

## Context

ExtensionLens scans untrusted extension directories. It must not execute source, follow links outside the target, read special files, or consume unbounded filesystem and memory resources.

## Decision

Reject stream-wrapper paths before filesystem calls. Resolve the requested root canonically; a root symlink is accepted and its resolved directory becomes the root. Skip symlinks below the root and all non-regular files. Enumerate entries with a bounded `FilesystemIterator`, retaining no more than the remaining visited-entry budget, then sort that bounded set. Emit a fixed overflow issue when enumeration exceeds the budget. Enforce configurable limits for visited entries, indexed files, per-file bytes, total bytes, directory depth, facts, and unresolved records. Read each accepted file once into a bounded byte snapshot used for both hashing and PHP parsing.

## Consequences

Reports expose relative metadata and scan issues, not file bodies. Limit and read errors can produce `PARTIAL` results. Open-file identity and canonical-path checks may detect concurrent replacements, but they do not provide an atomic filesystem snapshot or isolation. Invalid UTF-8 paths are excluded using an ASCII base64 diagnostic path; invalid UTF-8 PHP contents are indexed by digest and skipped by the parser.
