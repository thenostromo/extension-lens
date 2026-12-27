#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
for spec in \
    'fixtures/shopware/SyntheticIntegration|--format=markdown|docs/examples/report-v4-markdown.md' \
    'fixtures/shopware/SyntheticIntegration|--semantic=static --format=markdown|docs/examples/report-v5-markdown.md'; do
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
php "$root_dir/tools/generate-qa-markdown-example.php" >"$temporary"
if ! cmp -s "$temporary" "$root_dir/docs/examples/report-v7-qa-static.md"; then
    echo "Committed static QA Markdown example differs from fresh CLI output." >&2
    rm -f "$temporary"
    exit 1
fi
rm -f "$temporary"

temporary="$(mktemp)"
php "$root_dir/tools/generate-mocked-qa-markdown-example.php" >"$temporary"
if ! cmp -s "$temporary" "$root_dir/docs/examples/report-v7-qa-ai-mocked.md"; then
    echo "Committed mocked AI-composed QA Markdown example differs from fresh CLI output." >&2
    rm -f "$temporary"
    exit 1
fi
rm -f "$temporary"

echo "Committed Markdown examples match fresh CLI output, including mocked v6 AI and v7 QA output."
