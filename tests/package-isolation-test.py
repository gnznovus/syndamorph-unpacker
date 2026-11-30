"""Regression: Unpacker packages must never contain another plugin's runtime."""
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import zipfile

SOURCE = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory() as folder:
    root = Path(folder) / "source"
    base = root / "syndamorph-unpacker-poc"
    shutil.copytree(SOURCE / "syndamorph-unpacker-poc", base)
    script = SOURCE / "scripts/package_release.py"
    output = Path(folder) / "unpacker.zip"
    import re
    header = (base / "syndamorph-unpacker-poc.php").read_text()
    version = re.search(r"^ \* Version: (\d+\.\d+\.\d+)$", header, re.M).group(1)
    command = [sys.executable, str(script), str(root), str(output), version]

    clean = subprocess.run(command, capture_output=True, text=True)
    assert clean.returncode == 0, clean.stderr
    with zipfile.ZipFile(output) as package:
        assert package.namelist()
        assert not any("/runtime/" in name for name in package.namelist())

    runtime = base / "runtime" / "includes"
    runtime.mkdir(parents=True)
    (runtime / "production-tabs.php").write_text("<?php function syndamorph_tabs_panels() {}")
    contaminated = subprocess.run(command, capture_output=True, text=True)
    assert contaminated.returncode != 0, "Contaminated runtime was packaged"
    assert "Unexpected SyndaMorph runtime" in contaminated.stderr

print("PASS: Unpacker release packaging rejects duplicate runtime modules")
