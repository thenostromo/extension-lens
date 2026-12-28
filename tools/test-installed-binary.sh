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

version_output="$("$temp_project/custom_vendor/bin/extension-lens" --version)"
if [[ "$version_output" != 'ExtensionLens 0.2.0' ]]; then
    echo "Unexpected installed binary version output." >&2
    exit 1
fi
"$temp_project/custom_vendor/bin/extension-lens" analyze --help >/dev/null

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

fixture="$root_dir/fixtures/shopware/SyntheticIntegration"
static_output_file="$temp_project/static.json"
semantic_output_file="$temp_project/semantic.json"
qa_fixture_output_file="$temp_project/qa.json"
fixture_markdown_file="$temp_project/qa.md"
fixture_summary_file="$temp_project/summary.md"
platform_none_file="$temp_project/platform-none.md"
ai_preview_file="$temp_project/ai-preview.json"
ai_context_preview_file="$temp_project/ai-context-preview.json"
set +e
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" >"$static_output_file"
static_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --semantic=static >"$semantic_output_file"
semantic_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --qa=static >"$qa_fixture_output_file"
qa_fixture_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --semantic=static --qa=static --format=markdown >"$fixture_markdown_file"
fixture_markdown_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --semantic=static --qa=static --format=markdown --view=summary >"$fixture_summary_file"
fixture_summary_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --platform=none --format=markdown >"$platform_none_file"
platform_none_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --semantic=ai --ai-provider=openai --ai-model=fixture-model --ai-preview >"$ai_preview_file"
ai_preview_exit=$?
"$temp_project/custom_vendor/bin/extension-lens" analyze "$fixture" --semantic=ai --ai-provider=openai --ai-model=fixture-model --ai-preview --ai-preview-context >"$ai_context_preview_file"
ai_context_preview_exit=$?
set -e

if [[ "$static_exit" -ne 0 || "$semantic_exit" -ne 0 || "$qa_fixture_exit" -ne 0 || "$fixture_markdown_exit" -ne 0 || "$fixture_summary_exit" -ne 0 || "$platform_none_exit" -ne 0 || "$ai_preview_exit" -ne 0 || "$ai_context_preview_exit" -ne 0 ]]; then
    echo "Installed binary failed a useful synthetic fixture report mode." >&2
    exit 1
fi
php -r '$v=json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if ($v["schema_version"]!=="4.0.0" || $v["facts"]===[]) exit(1);' "$static_output_file"
php -r '$v=json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if ($v["schema_version"]!=="5.0.1" || $v["semantic"]["capabilities"]===[]) exit(1);' "$semantic_output_file"
php -r '$v=json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if ($v["schema_version"]!=="7.0.1" || $v["qa"]["scenarios"]===[]) exit(1);' "$qa_fixture_output_file"
if ! grep -q '^## Recommended QA checks$' "$fixture_markdown_file"; then
    echo "Installed binary did not render static semantic plus QA Markdown." >&2
    exit 1
fi
if ! grep -q '^# ExtensionLens functional summary$' "$fixture_summary_file"; then
    echo "Installed binary did not render the summary view." >&2
    exit 1
fi
php -r '$v=json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if ($v["schema_version"]!=="6.0.0" || $v["ai"]["status"]!=="PREVIEW" || $v["ai"]["transmission"]["attempted"]!==false) exit(1);' "$ai_preview_file"
php -r '$v=json_decode(file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if (!isset($v["ai"]["preview_context"]["context_json"]) || $v["ai"]["transmission"]["attempted"]!==false) exit(1);' "$ai_context_preview_file"

echo "Installed Composer binary test passed."
