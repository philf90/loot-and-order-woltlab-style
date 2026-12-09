#!/usr/bin/env python3
"""Extract the registered style variables and their default values from a
WoltLab Suite `install.sql` and print them as a Markdown table.

Usage:
    python3 -I scripts/extract-style-variables.py <path/to/install.sql> [source-label]

The `install.sql` is part of the official WoltLab Suite Core release
(`upload/WCFSetup.tar.gz` -> `setup/db/install.sql`) and of the public
repository https://github.com/WoltLab/WCF (`wcfsetup/setup/db/install.sql`).
Only facts (variable names and default values) are extracted; no WoltLab
source code is copied into this repository.
"""
import hashlib
import re
import sys

PATTERN = re.compile(
    r"INSERT INTO wcf1_style_variable \(variableName, defaultValue, defaultValueDarkMode\) "
    r"VALUES\s*\('((?:[^'\\]|\\.)*)',\s*'((?:[^'\\]|\\.|'')*)',\s*(NULL|'(?:[^'\\]|\\.|'')*')\);"
)


def unquote(value: str) -> str:
    return value.replace("''", "'").replace("\\'", "'")


def cell(value: str) -> str:
    value = value.replace("|", "\\|").replace("\n", " ")
    return f"`{value}`" if value else "*(leer)*"


def main() -> int:
    if len(sys.argv) < 2:
        print(__doc__, file=sys.stderr)
        return 2
    path = sys.argv[1]
    label = sys.argv[2] if len(sys.argv) > 2 else path
    raw = open(path, "rb").read()
    sql = raw.decode("utf-8")
    rows = PATTERN.findall(sql)
    total_inserts = sql.count("INSERT INTO wcf1_style_variable ")
    if len(rows) != total_inserts:
        print(f"error: parsed {len(rows)} of {total_inserts} INSERT statements", file=sys.stderr)
        return 1

    print("# WoltLab Suite 6.2.9 – registrierte Stilvariablen (Referenz)")
    print()
    print("Automatisch erzeugt mit `scripts/extract-style-variables.py`. Nicht manuell bearbeiten.")
    print()
    print(f"- Quelle: {label}")
    print(f"- SHA-256 der Quelldatei: `{hashlib.sha256(raw).hexdigest()}`")
    print(f"- Anzahl Variablen: {len(rows)}")
    print("- Spalte *Dark-Default*: `NULL` bedeutet, dass die Variable keinen eigenen Dunkelmodus-Wert besitzt.")
    print()
    print("Beim Stilimport übernimmt `StyleEditor::setVariables()` nur Namen, die in `wcf1_style_variable`")
    print("registriert sind; unbekannte Namen werden stillschweigend verworfen. Diese Tabelle enthält nur die")
    print("vom Core registrierten Variablen. Installierte Anwendungen (z. B. WoltLab Suite Forum) können weitere")
    print("Variablen registrieren; diese sind hier nicht enthalten und müssen an einer Testinstallation ermittelt werden.")
    print()
    print("| # | Variable | Default (hell) | Dark-Default |")
    print("|---:|---|---|---|")
    for index, (name, default, dark) in enumerate(rows, 1):
        dark_value = "NULL" if dark == "NULL" else cell(unquote(dark[1:-1]))
        print(f"| {index} | `{name}` | {cell(unquote(default))} | {dark_value} |")
    return 0


if __name__ == "__main__":
    sys.exit(main())
