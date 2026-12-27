#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
output_file="$(mktemp)"
error_file="$(mktemp)"
target_dir="$(mktemp -d)"
trap 'rm -f "$output_file" "$error_file"; rm -rf "$target_dir"' EXIT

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
php "$root_dir/bin/extension-lens" analyze "$target_dir" --qa=static >"$output_file"
exit_code=$?
set -e
if [[ "$exit_code" -ne 3 ]]; then
    echo "Expected empty QA analysis to exit with 3, got $exit_code." >&2
    exit 1
fi
php -r '$r = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR); if ($r["schema_version"] !== "7.0.0" || $r["analysis"]["status"] !== "NOT_ANALYZED" || $r["qa"]["status"] !== "NOT_ANALYZED" || $r["qa"]["scenarios"] !== []) { exit(1); }' "$output_file"

set +e
php "$root_dir/bin/extension-lens" analyze 'fixtures/shopware/SyntheticIntegration' --semantic=ai --ai-provider=openai --ai-model=fixture-model >"$output_file" 2>"$error_file"
exit_code=$?
set -e

if [[ "$exit_code" -ne 2 || -s "$output_file" ]] || ! grep -q 'explicit --allow-ai-transmission' "$error_file"; then
    echo "Expected unauthorized AI mode to return 2 with diagnostics only on stderr." >&2
    exit 1
fi

php "$root_dir/bin/extension-lens" analyze 'fixtures/shopware/SyntheticIntegration' --semantic=ai --ai-provider=openai --ai-model=fixture-model --ai-preview >"$output_file"
php -r '$r = json_decode(file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR); if ($r["schema_version"] !== "6.0.0" || $r["ai"]["status"] !== "PREVIEW" || $r["ai"]["transmission"]["attempted"] !== false) { exit(1); }' "$output_file"

set +e
php "$root_dir/bin/extension-lens" analyze '   ' >/dev/null 2>&1
exit_code=$?
set -e

if [[ "$exit_code" -ne 2 ]]; then
    echo "Expected an empty target to exit with 2, got $exit_code." >&2
    exit 1
fi

echo "CLI smoke tests passed."
