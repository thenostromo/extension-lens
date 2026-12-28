#!/usr/bin/env bash

set -euo pipefail

root_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
temp_dir="$(mktemp -d)"
trap 'rm -rf "$temp_dir"' EXIT

mkdir -p "$temp_dir/archive" "$temp_dir/package"
fixture_dir="$temp_dir/external-fixture"
cp -R "$root_dir/fixtures/shopware/SyntheticIntegration" "$fixture_dir"

composer archive --working-dir "$root_dir" --format=zip --dir="$temp_dir/archive" --no-interaction >/dev/null
archive_file="$(find "$temp_dir/archive" -maxdepth 1 -type f -name '*.zip' -print -quit)"
if [[ -z "$archive_file" ]]; then
    echo "Composer did not create a source archive." >&2
    exit 1
fi
archive_checksum_file="$temp_dir/archive/SHA256SUMS"
(cd "$temp_dir/archive" && sha256sum "$(basename "$archive_file")" > "$archive_checksum_file" && sha256sum -c "$archive_checksum_file")
archive_checksum="$(awk '{print $1}' "$archive_checksum_file")"

archive_paths="$temp_dir/archive-paths.txt"
unzip -Z1 "$archive_file" >"$archive_paths"
for required in composer.json composer.lock LICENSE bin/extension-lens; do
    if ! grep -Fxq "$required" "$archive_paths"; then
        echo "Required runtime file is absent from the source archive: $required" >&2
        exit 1
    fi
done
if ! grep -Eq '^src/.+\.php$' "$archive_paths"; then
    echo "Runtime source files are absent from the source archive." >&2
    exit 1
fi

if grep -Eiq '(^|/)(\.env[^/]*|vendor|tests|fixtures|tools|\.git|\.phpstan-cache|\.phpunit\.cache|\.php-cs-fixer\.cache|\.php-cs-fixer\.dist\.php|validation|evaluations)(/|$)|(^|/)phpstan\.neon$|(^|/)phpunit\.xml\.dist$' "$archive_paths"; then
    echo "The source archive contains excluded local or development files." >&2
    exit 1
fi

unzip -q "$archive_file" -d "$temp_dir/package"
if [[ ! -x "$temp_dir/package/bin/extension-lens" ]]; then
    echo "The packaged CLI lost its executable bit." >&2
    exit 1
fi
php -r '
$package = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
if (($package["name"] ?? null) !== "thenostromo/extension-lens"
    || ($package["autoload"]["psr-4"]["ExtensionLens\\"] ?? null) !== "src/"
    || !in_array("bin/extension-lens", $package["bin"] ?? [], true)) {
    fwrite(STDERR, "Composer runtime package metadata is incomplete.\n");
    exit(1);
}
' "$temp_dir/package/composer.json"
if grep -R -I -Eiq 'sk-[A-Za-z0-9]{20,}|Bearer[[:space:]]+[A-Za-z0-9._~+/-]{24,}|OPENAI_API_KEY[[:space:]]*[:=][[:space:]]*[A-Za-z0-9._-]{16,}' "$temp_dir/package"; then
    echo "A recognizable credential pattern was found in the source archive." >&2
    exit 1
fi

composer install --working-dir "$temp_dir/package" --no-dev --prefer-dist --no-interaction --no-progress
php -r '
$installed = json_decode((string) file_get_contents($argv[1]), true, flags: JSON_THROW_ON_ERROR);
$forbidden = ["friendsofphp/php-cs-fixer", "opis/json-schema", "phpstan/phpstan", "phpunit/phpunit"];
foreach ($installed["packages"] ?? [] as $package) {
    if (in_array($package["name"] ?? "", $forbidden, true)) {
        fwrite(STDERR, "A development dependency was installed in production mode.\n");
        exit(1);
    }
}
' "$temp_dir/package/vendor/composer/installed.json"

cli="$temp_dir/package/bin/extension-lens"
version_output="$(php "$cli" --version)"
if [[ "$version_output" != 'ExtensionLens 0.2.0' ]]; then
    echo "Unexpected production archive CLI version output." >&2
    exit 1
fi
php "$cli" analyze --help >/dev/null

run_cli() {
    local output_file="$1"
    local expected_exit="$2"
    shift 2
    local actual_exit=0
    php "$cli" analyze "$@" >"$output_file" 2>"$temp_dir/diagnostic.txt" || actual_exit=$?
    if [[ "$actual_exit" -ne "$expected_exit" ]]; then
        echo "Expected CLI exit $expected_exit, received $actual_exit." >&2
        exit 1
    fi
}

run_cli "$temp_dir/v4.json" 0 "$fixture_dir"
run_cli "$temp_dir/v5.json" 0 "$fixture_dir" --semantic=static
run_cli "$temp_dir/v7.json" 0 "$fixture_dir" --qa=static
run_cli "$temp_dir/v6-preview.json" 0 "$fixture_dir" --semantic=ai --ai-provider=openai --ai-model=fixture-model --ai-preview
run_cli "$temp_dir/v6-detailed-preview.json" 0 "$fixture_dir" --semantic=ai --ai-provider=openai --ai-model=fixture-model --ai-preview --ai-preview-context
run_cli "$temp_dir/qa.md" 0 "$fixture_dir" --semantic=static --qa=static --format=markdown
run_cli "$temp_dir/summary.md" 0 "$fixture_dir" --semantic=static --qa=static --format=markdown --view=summary
run_cli "$temp_dir/platform-none.md" 0 "$fixture_dir" --platform=none --format=markdown
run_cli "$temp_dir/invalid.json" 2 "$temp_dir/does-not-exist"
mkdir "$temp_dir/empty-target"
run_cli "$temp_dir/empty.json" 3 "$temp_dir/empty-target"

php -r '
$expected = ["v4.json" => "4.0.0", "v5.json" => "5.0.1", "v7.json" => "7.0.1"];
foreach ($expected as $file => $version) {
    $report = json_decode((string) file_get_contents($argv[1] . "/" . $file), true, flags: JSON_THROW_ON_ERROR);
    if (($report["schema_version"] ?? null) !== $version) {
        fwrite(STDERR, "Unexpected report version in $file.\n");
        exit(1);
    }
}
' "$temp_dir"
php -r '$report=json_decode((string)file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if (($report["schema_version"]??null)!=="6.0.0" || ($report["ai"]["status"]??null)!=="PREVIEW" || ($report["ai"]["transmission"]["attempted"]??true)!==false) exit(1);' "$temp_dir/v6-preview.json"
php -r '$report=json_decode((string)file_get_contents($argv[1]),true,flags:JSON_THROW_ON_ERROR); if (!isset($report["ai"]["preview_context"]["context_json"]) || ($report["ai"]["transmission"]["attempted"]??true)!==false) exit(1);' "$temp_dir/v6-detailed-preview.json"
if ! grep -q '^## Recommended QA checks$' "$temp_dir/qa.md"; then
    echo "The production archive did not render the expected QA Markdown section." >&2
    exit 1
fi
if ! grep -q '^# ExtensionLens functional summary$' "$temp_dir/summary.md"; then
    echo "The production archive did not render the summary view." >&2
    exit 1
fi
if ! grep -q 'Platform analysis: Disabled by --platform=none' "$temp_dir/platform-none.md"; then
    echo "The production archive did not honor --platform=none." >&2
    exit 1
fi
if [[ ! -s "$temp_dir/v4.json" || ! -s "$temp_dir/v5.json" || ! -s "$temp_dir/v7.json" ]]; then
    echo "A production archive report was empty." >&2
    exit 1
fi

echo "Production source archive verification passed; SHA-256: $archive_checksum"
