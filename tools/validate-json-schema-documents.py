#!/usr/bin/env python3
"""Validate active Draft 2020-12 schemas and their local reference graph."""

from __future__ import annotations

import json
from pathlib import Path
from urllib.parse import urldefrag, urlsplit

from jsonschema.exceptions import SchemaError
from jsonschema.validators import validator_for

ROOT = Path(__file__).resolve().parents[1]
SCHEMA_DIR = ROOT / "docs" / "schemas"
ACTIVE = [
    "report-v1.schema.json",
    "report-v2.schema.json",
    "report-v3.schema.json",
    "report-v4.schema.json",
    "report-v5.0.1.schema.json",
    "report-v6.schema.json",
    "report-v7.0.1.schema.json",
]


def pointer(root: object, fragment: str, origin: str) -> object:
    if not fragment:
        return root
    if not fragment.startswith("/"):
        raise ValueError(f"Unsupported non-pointer local fragment in {origin}: #{fragment}")
    value = root
    for raw in fragment[1:].split("/"):
        token = raw.replace("~1", "/").replace("~0", "~")
        if isinstance(value, dict) and token in value:
            value = value[token]
        elif isinstance(value, list) and token.isdecimal() and int(token) < len(value):
            value = value[int(token)]
        else:
            raise ValueError(f"Unresolved JSON Pointer in {origin}: #{fragment}")
    return value


def references(value: object, origin: str):
    if isinstance(value, dict):
        for keyword in ("$ref", "$dynamicRef"):
            ref = value.get(keyword)
            if isinstance(ref, str):
                yield ref, origin
        for child in value.values():
            yield from references(child, origin)
    elif isinstance(value, list):
        for child in value:
            yield from references(child, origin)


def main() -> None:
    documents: dict[str, object] = {}
    ids: set[str] = set()
    for filename in ACTIVE:
        path = SCHEMA_DIR / filename
        schema = json.loads(path.read_text(encoding="utf-8"))
        if schema.get("$schema") != "https://json-schema.org/draft/2020-12/schema":
            raise ValueError(f"{filename} does not declare Draft 2020-12")
        schema_id = schema.get("$id")
        if not isinstance(schema_id, str) or schema_id in ids:
            raise ValueError(f"{filename} has a missing or duplicate schema ID")
        ids.add(schema_id)
        validator_for(schema).check_schema(schema)
        documents[filename] = schema

    # Confirm the frozen defect remains an explicitly reported historical exception.
    legacy_v5 = json.loads((SCHEMA_DIR / "report-v5.schema.json").read_text(encoding="utf-8"))
    try:
        validator_for(legacy_v5).check_schema(legacy_v5)
    except SchemaError:
        print("Known historical defect: frozen v5.0.0 fails Draft 2020-12 meta-schema validation.")
    else:
        raise ValueError("The documented frozen v5.0.0 schema defect was not reproduced")
    legacy_v7 = json.loads((SCHEMA_DIR / "report-v7.schema.json").read_text(encoding="utf-8"))
    validator_for(legacy_v7).check_schema(legacy_v7)

    # The reference resolver is deliberately closed over files in docs/schemas.
    for filename, schema in documents.items():
        for ref, origin in references(schema, filename):
            if ref.startswith("#"):
                pointer(schema, ref[1:], origin)
                continue
            split = urlsplit(ref)
            if split.scheme or split.netloc or split.query:
                raise ValueError(f"Non-local active schema reference is forbidden: {filename}: {ref}")
            target_name, fragment = urldefrag(ref)
            target = documents.get(target_name)
            if target is None:
                candidate = SCHEMA_DIR / target_name
                if not target_name or not candidate.is_file():
                    raise ValueError(f"Unresolved local schema reference: {filename}: {ref}")
                target = json.loads(candidate.read_text(encoding="utf-8"))
                validator_for(target).check_schema(target)
            if fragment:
                pointer(target, fragment, f"{filename}: {ref}")

    print("Active Draft 2020-12 schemas are meta-schema valid; all active references resolve locally.")
    print("Frozen v7.0.0 is itself meta-schema valid but references the defective v5.0.0 schema transitively.")


if __name__ == "__main__":
    main()
