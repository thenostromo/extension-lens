#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
for spec in \
    'fixtures/shopware/SyntheticIntegration|--format=markdown|docs/examples/report-v4-markdown.md' \
    'fixtures/shopware/SyntheticIntegration|--semantic=static --format=markdown|docs/examples/report-v5.0.1-markdown.md' \
    'fixtures/shopware/SyntheticIntegration|--qa=static --format=markdown|docs/examples/report-v7.0.1-qa-static.md'; do
    IFS='|' read -r target options expected <<<"$spec"
    temporary="$(mktemp)"
    # options are fixed project-owned arguments listed above, not user input.
    # shellcheck disable=SC2086
    php "$root_dir/bin/extension-lens" analyze "$target" $options >"$temporary"
    if ! cmp -s "$temporary" "$root_dir/$expected"; then
        echo "Committed Markdown example differs from fresh CLI output: $expected" >&2
        rm -f "$temporary"
        exit 1
    fi
    rm -f "$temporary"
done

temporary="$(mktemp)"
php "$root_dir/tools/generate-mocked-markdown-example.php" >"$temporary"
if ! cmp -s "$temporary" "$root_dir/docs/examples/report-v6-ai-mocked.md"; then
    echo "Committed mocked v6 Markdown example differs from fresh fake-provider CLI output." >&2
    rm -f "$temporary"
    exit 1
fi
rm -f "$temporary"

temporary="$(mktemp)"
php "$root_dir/tools/generate-mocked-qa-markdown-example.php" >"$temporary"
if ! cmp -s "$temporary" "$root_dir/docs/examples/report-v7.0.1-qa-ai-mocked.md"; then
    echo "Committed mocked AI-composed v7.0.1 QA Markdown example differs from fresh CLI output." >&2
    rm -f "$temporary"
    exit 1
fi
rm -f "$temporary"

temporary="$(mktemp)"
php "$root_dir/tools/generate-mocked-qa-json-example.php" >"$temporary"
if ! cmp -s "$temporary" "$root_dir/docs/examples/report-v7.0.1-qa-ai-mocked.json"; then
    echo "Committed mocked v7.0.1 QA JSON example differs from fresh fake-provider output." >&2
    rm -f "$temporary"
    exit 1
fi
rm -f "$temporary"

echo "Committed Markdown examples match fresh CLI output, including v5.0.1/v7.0.1 and mocked AI."
