#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "$0")/.." && pwd)"
demo_file="$root_dir/docs/examples/cli-summary-demo.md"
actual_output="$(php "$root_dir/bin/extension-lens" analyze "$root_dir/fixtures/shopware/SyntheticIntegration" --semantic=static --qa=static --format=markdown --view=summary)"

inside_output=false
command_seen=false
expected_command='$ php bin/extension-lens analyze fixtures/shopware/SyntheticIntegration --semantic=static --qa=static --format=markdown --view=summary'
while IFS= read -r line; do
    if [[ "$line" == '~~~text' ]]; then
        inside_output=true
        continue
    fi
    if [[ "$inside_output" == true && "$line" == '~~~' ]]; then
        break
    fi
    if [[ "$inside_output" != true || -z "$line" ]]; then
        continue
    fi
    if [[ "$line" == '$ '* ]]; then
        if [[ "$line" != "$expected_command" ]]; then
            echo "CLI demo command does not match the checked synthetic invocation." >&2
            exit 1
        fi
        command_seen=true
        continue
    fi
    if ! grep -F -x -q -- "$line" <<<"$actual_output"; then
        echo "CLI demo line is not present in fresh synthetic fixture output: $line" >&2
        exit 1
    fi
done < "$demo_file"
if [[ "$command_seen" != true ]]; then
    echo "CLI demo command is missing." >&2
    exit 1
fi

python3 - "$root_dir" <<'PY'
from pathlib import Path
import re
import sys

root = Path(sys.argv[1])
documents = [
    root / "README.md",
    root / "docs/examples/cli-summary-demo.md",
    root / "docs/validation/EL-014-post-release-documentation.md",
]
errors = []
for document in documents:
    text = document.read_text(encoding="utf-8")
    for destination in re.findall(r"!?\[[^]]*\]\(([^)]+)\)", text):
        if destination.startswith(("https://", "http://", "mailto:")):
            continue
        path = destination.split("#", 1)[0]
        if path and not (document.parent / path).exists():
            errors.append(f"{document.relative_to(root)}: {destination}")
if errors:
    print("\n".join(errors), file=sys.stderr)
    raise SystemExit(1)
print(f"Checked internal links in {len(documents)} public documents.")
PY

echo "Synthetic CLI demo matches fresh output."
