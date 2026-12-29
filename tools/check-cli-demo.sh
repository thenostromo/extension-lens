#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "$0")/.." && pwd)"
demo_file="$root_dir/docs/examples/cli-summary-demo.md"
summary_file="$root_dir/docs/examples/report-summary-synthetic.md"
temporary_summary="$(mktemp)"
trap 'rm -f "$temporary_summary"' EXIT

php "$root_dir/bin/extension-lens" analyze "$root_dir/fixtures/shopware/SyntheticIntegration" --semantic=static --qa=static --format=markdown --view=summary > "$temporary_summary"
if ! cmp -s "$temporary_summary" "$summary_file"; then
    echo "Committed synthetic Summary Markdown differs from fresh CLI output." >&2
    exit 1
fi
actual_output="$(cat "$temporary_summary")"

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
    root / "docs/examples/report-summary-synthetic.md",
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
            errors.append(f"{document.relative_to(root)}: broken link {destination}")

demo = (root / "docs/examples/cli-summary-demo.md").read_text(encoding="utf-8")
summary = (root / "docs/examples/report-summary-synthetic.md").read_text(encoding="utf-8")
if "## Evidence appendix" not in summary:
    errors.append("Synthetic Summary Markdown has no Evidence appendix.")
else:
    appendix = summary.split("## Evidence appendix", 1)[1]
    code_block = re.search(r"~~~text\n(.*?)\n~~~", demo, re.DOTALL)
    if code_block is None:
        errors.append("CLI demonstration output block is missing.")
    else:
        aliases = set(re.findall(r"\b([FQ]\d{3})\b", code_block.group(1)))
        fact_mappings = {
            match.group(1): {
                "fact": match.group(2),
                "evidence": match.group(3),
                "path": match.group(4),
                "start_line": match.group(5),
            }
            for match in re.finditer(
                r"\[(F\d{3})\] \x60(fact-[0-9a-f]+)\x60 / \x60(ev-[0-9a-f]+)\x60 — \x60([^\x60]+)\x60:(\d+)(?:–(\d+))?",
                appendix,
            )
        }
        qa_mappings = {
            match.group(1): match.group(2)
            for match in re.finditer(r"\[(Q\d{3})\] QA scenario \x60(qa-[0-9a-f]+)\x60", appendix)
        }
        for alias in aliases:
            if alias.startswith("F"):
                if alias not in fact_mappings:
                    errors.append(f"{alias} in the CLI excerpt has no generated fact/evidence/path mapping.")
            elif alias not in qa_mappings:
                errors.append(f"{alias} in the CLI excerpt has no generated QA scenario mapping.")

if errors:
    print("\n".join(errors), file=sys.stderr)
    raise SystemExit(1)
print(f"Checked internal links in {len(documents)} public documents and resolved all demo F/Q aliases.")
PY

echo "Synthetic CLI demo and evidence mappings match fresh output."
