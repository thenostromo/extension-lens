# ADR 0003: Bound Local Scanning to a Canonical Root

- Status: Accepted
- Date: 2026-12-26

## Context

ExtensionLens scans untrusted extension directories. It must not execute source, follow links outside the target, read special files, or consume unbounded filesystem and memory resources.

## Decision

Resolve the requested root canonically, traverse entries in a deterministic sorted order, skip symlinks and non-regular files, and validate canonical paths before opening files. Exclude hidden entries and common dependency/cache directories. Enforce configurable limits for visited entries, indexed files, per-file bytes, total bytes, and directory depth. Read each accepted file once into a bounded byte snapshot used for both hashing and PHP parsing.

## Consequences

Reports expose relative metadata and scan issues, not file bodies. Limit and read errors can produce `PARTIAL` results. A filesystem race that replaces entries during traversal is rejected when opened-file identity and path checks differ.
