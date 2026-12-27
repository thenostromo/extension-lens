#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
output_file="$(mktemp)"
target_dir="$(mktemp -d)"
trap 'rm -f "$output_file"; rm -rf "$target_dir"' EXIT

set +e
php "$root_dir/bin/extension-lens" analyze "$target_dir" >"$output_file"
exit_code=$?
set -e

if [[ "$exit_code" -ne 3 ]]; then
    echo "Expected NOT_ANALYZED to exit with 3, got $exit_code." >&2
    exit 1
fi

php -r '$r = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR); if ($r["analysis"]["status"] !== "NOT_ANALYZED" || $r["schema_version"] !== "4.0.0" || $r["evidence"] !== [] || $r["facts"] !== [] || $r["unresolved"] !== []) { exit(1); }' "$output_file"

set +e
php "$root_dir/bin/extension-lens" analyze '   ' >/dev/null 2>&1
exit_code=$?
set -e

if [[ "$exit_code" -ne 2 ]]; then
    echo "Expected an empty target to exit with 2, got $exit_code." >&2
    exit 1
fi

echo "CLI smoke tests passed."
