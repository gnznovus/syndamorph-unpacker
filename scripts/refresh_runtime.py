#!/usr/bin/env python3
"""Refresh Unpacker's private Runtime from a separately generated producer bundle.

The committed Unpacker bootstrap owns coexistence policy; producer-generated
component code and assets are imported from a staging directory, never in place.
"""
import argparse
import hashlib
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1] / "syndamorph-unpacker-poc" / "runtime"
NAMESPACE = "namespace SyndaMorph\\Unpacker\\Runtime;\n\n"

def inventory(files):
    return "".join(f"{hashlib.sha256(data).hexdigest()}  {name}\n"
                   for name, data in sorted(files.items())).encode("ascii")

def read_bundle(directory):
    files = {p.relative_to(directory).as_posix(): p.read_bytes()
             for p in directory.rglob("*") if p.is_file() and p.name != "bundle.sha256"}
    if (directory / "bundle.sha256").read_bytes() != inventory(files):
        raise ValueError("Runtime inventory mismatch")
    return files

def isolate(data):
    source = data.decode("utf-8")
    if not source.startswith("<?php\n") or "namespace " in source:
        raise ValueError("Unexpected producer PHP prologue")
    source = "<?php\n" + NAMESPACE + source[len("<?php\n"):]
    source = re.sub(r"\bnew WP_HTML_Tag_Processor\b", lambda _: r"new \WP_HTML_Tag_Processor", source)
    source = re.sub(r"(['\"])(syndamorph_[a-z0-9_]+)\1",
                    lambda m: "__NAMESPACE__ . '\\\\" + m[2] + "'", source)
    source = re.sub(r"\b(add_action|add_filter)\s*\(",
                    lambda m: "syndamorph_runtime_" + m[1] + "(", source)
    return source.encode("utf-8")

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", nargs="?", type=Path, help="Producer bundle generated into a separate directory")
    parser.add_argument("--check", action="store_true", help="Check the committed private bundle")
    args = parser.parse_args()
    current = read_bundle(ROOT)
    if args.check:
        for name, data in current.items():
            if name.startswith("includes/") and name.endswith(".php"):
                if not data.startswith(("<?php\n" + NAMESPACE).encode()):
                    raise ValueError(f"Global Runtime component: {name}")
                if re.search(rb"\b(add_action|add_filter)\s*\(", data):
                    raise ValueError(f"Unowned hook in Runtime component: {name}")
        print("Private Runtime inventory and namespace verified")
        return
    if not args.source or args.source.resolve() == ROOT.resolve():
        parser.error("Generate producer Runtime into a separate staging directory")
    files = read_bundle(args.source.resolve())
    if files.keys() != current.keys():
        raise ValueError("Runtime file set changed; review the compatibility contract before refreshing")
    files["syndamorph.php"] = current["syndamorph.php"]
    for name in files:
        if name.startswith("includes/") and name.endswith(".php"):
            files[name] = isolate(files[name])
    for name, data in files.items():
        (ROOT / name).write_bytes(data)
    (ROOT / "bundle.sha256").write_bytes(inventory(files))
    print("Private Runtime refreshed; run coexistence and packaging tests")

if __name__ == "__main__":
    main()
