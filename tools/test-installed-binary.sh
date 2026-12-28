#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
temp_project="$(mktemp -d)"
trap 'rm -rf "$temp_project"' EXIT

cat > "$temp_project/composer.json" <<JSON
{
  "repositories": [{
    "type": "path",
    "url": "$root_dir",
    "options": {
      "symlink": false,
      "versions": {"thenostromo/extension-lens": "dev-main"}
    }
  }],
  "config": {"vendor-dir": "custom_vendor"},
  "require": {"thenostromo/extension-lens": "dev-main"}
}
JSON

composer install --working-dir "$temp_project" --no-interaction --no-progress --prefer-dist
mkdir "$temp_project/target"

set +e
output="$("$temp_project/custom_vendor/bin/extension-lens" analyze "$temp_project/target" 2>&1)"
exit_code=$?
set -e

if [[ "$exit_code" -ne 3 ]]; then
    echo "Expected installed binary to exit with 3, got $exit_code." >&2
    echo "$output" >&2
    exit 1
fi

php -r '$r = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR); if ($r["target"] !== $argv[2] || $r["analysis"]["status"] !== "NOT_ANALYZED") { exit(1); }' "$output" "$temp_project/target"

set +e
qa_output="$("$temp_project/custom_vendor/bin/extension-lens" analyze "$temp_project/target" --qa=static 2>&1)"
qa_exit_code=$?
set -e
if [[ "$qa_exit_code" -ne 3 ]]; then
    echo "Expected installed binary QA mode to exit with 3, got $qa_exit_code." >&2
    exit 1
fi
php -r '$r = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR); if ($r["schema_version"] !== "7.0.1" || $r["qa"]["status"] !== "NOT_ANALYZED") { exit(1); }' "$qa_output"

set +e
markdown_output="$("$temp_project/custom_vendor/bin/extension-lens" analyze "$temp_project/target" --format=markdown 2>&1)"
markdown_exit_code=$?
set -e
if [[ "$markdown_exit_code" -ne 3 ]] || ! grep -q '^# ExtensionLens report$' <<<"$markdown_output"; then
    echo "Expected installed binary Markdown output with exit code 3." >&2
    exit 1
fi

echo "Installed Composer binary test passed."
