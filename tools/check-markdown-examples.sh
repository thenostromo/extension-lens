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

echo "Committed Markdown examples match fresh CLI output."
