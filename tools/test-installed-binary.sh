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

set +e
output="$("$temp_project/custom_vendor/bin/extension-lens" analyze 'installed/<comment>target</comment>' 2>&1)"
exit_code=$?
set -e

if [[ "$exit_code" -ne 3 ]]; then
    echo "Expected installed binary to exit with 3, got $exit_code." >&2
    echo "$output" >&2
    exit 1
fi

php -r '$r = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR); if ($r["target"] !== "installed/<comment>target</comment>" || $r["analysis"]["status"] !== "NOT_ANALYZED") { exit(1); }' "$output"

echo "Installed Composer binary test passed."
