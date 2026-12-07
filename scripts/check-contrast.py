#!/usr/bin/env python3
"""WCAG-2.x-Kontrastmessung der nativen Stilvariablen (src/style/variables.base.xml).

Aufruf:  python3 -I scripts/check-contrast.py [--markdown]

Prüft definierte Vordergrund/Hintergrund-Paare: Text ≥ 4,5 : 1, UI-Konturen/Fokus ≥ 3 : 1.
Paare der Stufe "info" (z. B. deaktivierte Elemente, WCAG 1.4.3 nimmt sie aus) werden nur
berichtet. Halbtransparente Farben werden über ContentBackground gelegt. Exit-Code 1, wenn ein
geprüftes Paar die Schwelle unterschreitet.
"""
import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
NS = {"w": "http://www.woltlab.com"}
FOCUS = "#E9A52B"  # $lo-focus-color in src/scss/_variables.scss

T, U, I = 4.5, 3.0, None  # Text, UI-Komponente, nur Information
PAIRS = [
    # (Vordergrund, Hintergrund, Schwelle, Kontext)
    ("ContentText", "ContentBackground", T, "Fließtext auf Seitengrund"),
    ("ContentText", "ContentContainerBackground", T, "Fließtext in Containern"),
    ("ContentDimmedText", "ContentBackground", T, "gedimmter Text"),
    ("ContentDimmedText", "ContentContainerBackground", T, "gedimmter Text in Containern"),
    ("ContentLink", "ContentBackground", T, "Link"),
    ("ContentLink", "ContentContainerBackground", T, "Link in Containern"),
    ("ContentLinkActive", "ContentContainerBackground", T, "Link :hover"),
    ("ContentDimmedLink", "ContentContainerBackground", T, "gedimmter Link"),
    ("ContentHeadlineText", "ContentContainerBackground", T, "Überschrift"),
    ("ContentHeadlineLinkActive", "ContentContainerBackground", T, "Überschriften-Link :hover"),
    ("TabularBoxHeadline", "ContentContainerBackground", T, "Tabellenkopf"),
    ("ButtonText", "ButtonBackground", T, "Schaltfläche"),
    ("ButtonTextActive", "ButtonBackgroundActive", T, "Schaltfläche :hover"),
    ("ButtonPrimaryText", "ButtonPrimaryBackground", T, "Primärschaltfläche"),
    ("ButtonPrimaryTextActive", "ButtonPrimaryBackgroundActive", T, "Primärschaltfläche :hover"),
    ("ButtonDisabledText", "ButtonDisabledBackground", I, "deaktiviert (ausgenommen)"),
    ("DropdownText", "DropdownBackground", T, "Dropdown"),
    ("DropdownLink", "DropdownBackground", T, "Dropdown-Link"),
    ("DropdownLinkActive", "DropdownBackgroundActive", T, "Dropdown-Link :hover"),
    ("EditorButtonText", "EditorButtonBackground", T, "Editor-Schaltfläche"),
    ("EditorButtonTextActive", "EditorButtonBackgroundActive", T, "Editor-Schaltfläche :hover"),
    ("EditorButtonTextDisabled", "EditorButtonBackground", I, "Editor deaktiviert (ausgenommen)"),
    ("FooterText", "FooterBackground", T, "Footer"),
    ("FooterLink", "FooterBackground", T, "Footer-Link"),
    ("FooterLinkActive", "FooterBackground", T, "Footer-Link :hover"),
    ("FooterHeadlineText", "FooterBackground", T, "Footer-Überschrift"),
    ("FooterBoxText", "FooterBoxBackground", T, "Footer-Box"),
    ("FooterBoxLink", "FooterBoxBackground", T, "Footer-Box-Link"),
    ("FooterBoxHeadlineText", "FooterBoxBackground", T, "Footer-Box-Überschrift"),
    ("FooterCopyrightText", "FooterCopyrightBackground", T, "Copyright"),
    ("FooterCopyrightLink", "FooterCopyrightBackground", T, "Copyright-Link"),
    ("HeaderText", "HeaderBackground", T, "Header"),
    ("HeaderLink", "HeaderBackground", T, "Header-Link"),
    ("HeaderLinkActive", "HeaderBackground", T, "Header-Link :hover"),
    ("HeaderMenuLink", "HeaderMenuLinkBackground", T, "Hauptmenü"),
    ("HeaderMenuLinkActive", "HeaderMenuLinkBackgroundActive", T, "Hauptmenü aktiv"),
    ("HeaderMenuDropdownLink", "HeaderMenuDropdownBackground", T, "Hauptmenü-Dropdown"),
    ("HeaderMenuDropdownLinkActive", "HeaderMenuDropdownBackgroundActive", T, "Hauptmenü-Dropdown :hover"),
    ("HeaderSearchBoxText", "HeaderSearchBoxBackground", T, "Suchfeld"),
    ("HeaderSearchBoxPlaceholder", "HeaderSearchBoxBackground", T, "Suchfeld-Platzhalter"),
    ("InputText", "InputBackground", T, "Eingabefeld"),
    ("InputTextActive", "InputBackgroundActive", T, "Eingabefeld :focus"),
    ("InputPlaceholder", "InputBackground", T, "Platzhalter"),
    ("InputLabel", "ContentContainerBackground", T, "Feldbeschriftung"),
    ("InputLabel", "ContentBackground", T, "Feldbeschriftung auf Seitengrund"),
    ("InputDisabledText", "InputDisabledBackground", I, "Eingabe deaktiviert (ausgenommen)"),
    ("InputBorder", "InputBackground", U, "Feldkontur"),
    ("InputBorderActive", "InputBackground", U, "Feldkontur :focus"),
    ("NavigationText", "NavigationBackground", T, "Breadcrumbs-Text"),
    ("NavigationLink", "NavigationBackground", T, "Breadcrumbs-Link"),
    ("NavigationLinkActive", "NavigationBackground", T, "Breadcrumbs-Link :hover"),
    ("SidebarText", "SidebarBackground", T, "Seitenleiste"),
    ("SidebarLink", "SidebarBackground", T, "Seitenleisten-Link"),
    ("SidebarLinkActive", "SidebarBackground", T, "Seitenleisten-Link :hover"),
    ("SidebarHeadlineText", "SidebarBackground", T, "Seitenleisten-Überschrift"),
    ("SidebarDimmedText", "SidebarBackground", T, "Seitenleiste gedimmt"),
    ("SidebarDimmedLink", "SidebarBackground", T, "Seitenleiste gedimmter Link"),
    ("StatusErrorText", "StatusErrorBackground", T, "Fehlermeldung"),
    ("StatusErrorLink", "StatusErrorBackground", T, "Fehlermeldung-Link"),
    ("StatusInfoText", "StatusInfoBackground", T, "Hinweis"),
    ("StatusInfoLink", "StatusInfoBackground", T, "Hinweis-Link"),
    ("StatusSuccessText", "StatusSuccessBackground", T, "Erfolg"),
    ("StatusSuccessLink", "StatusSuccessBackground", T, "Erfolg-Link"),
    ("StatusWarningText", "StatusWarningBackground", T, "Warnung"),
    ("StatusWarningLink", "StatusWarningBackground", T, "Warnung-Link"),
    ("TooltipText", "TooltipBackground", T, "Tooltip"),
    ("UserMenuText", "UserMenuBackground", T, "Benutzermenü"),
    ("UserMenuTextDimmed", "UserMenuBackground", T, "Benutzermenü gedimmt"),
    ("UserMenuTextActive", "UserMenuBackgroundActive", T, "Benutzermenü :hover"),
    ("#FOCUS", "ContentBackground", U, "Fokusring auf Seitengrund"),
    ("#FOCUS", "ContentContainerBackground", U, "Fokusring in Containern"),
    ("#FOCUS", "SidebarBackground", U, "Fokusring in der Seitenleiste"),
    ("#FOCUS", "HeaderMenuLinkBackgroundActive", I, "Fokusring auf rotem Menüpunkt"),
    ("ButtonBackground", "ContentContainerBackground", I, "Schaltflächenfläche vs. Container (Beschriftung trägt die Erkennbarkeit)"),
    ("ToggleButtonBackground", "ContentContainerBackground", U, "Schalter (aus) vs. Container"),
    ("ToggleButtonBackgroundActive", "ContentContainerBackground", U, "Schalter (an) vs. Container"),
]


def parse(value):
    value = value.strip()
    m = re.fullmatch(r"#([0-9a-fA-F]{6})", value)
    if m:
        h = m.group(1)
        return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4)) + (1.0,)
    m = re.fullmatch(r"rgba\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,\s*([\d.]+)\s*\)", value)
    if m:
        return tuple(int(m.group(i)) for i in (1, 2, 3)) + (float(m.group(4)),)
    raise ValueError(f"unsupported colour: {value}")


def over(fg, bg):
    a = fg[3]
    return tuple(round(fg[i] * a + bg[i] * (1 - a)) for i in range(3)) + (1.0,)


def luminance(c):
    def ch(v):
        v /= 255
        return v / 12.92 if v <= 0.03928 else ((v + 0.055) / 1.055) ** 2.4
    return 0.2126 * ch(c[0]) + 0.7152 * ch(c[1]) + 0.0722 * ch(c[2])


def ratio(a, b):
    la, lb = sorted((luminance(a), luminance(b)), reverse=True)
    return (la + 0.05) / (lb + 0.05)


def hexc(c):
    return "#%02X%02X%02X" % c[:3]


def main():
    tree = ET.parse(ROOT / "src/style/variables.base.xml")
    v = {e.get("name"): e.text for e in tree.getroot().findall("w:variable", NS)}
    page = parse(v["wcfContentBackground"])

    def colour(name):
        c = parse(FOCUS if name == "#FOCUS" else v["wcf" + name])
        return over(c, page) if c[3] < 1 else c

    markdown = "--markdown" in sys.argv
    failures = 0
    if markdown:
        print("| Vordergrund | Hintergrund | Kontext | Verhältnis | Soll | Ergebnis |")
        print("|---|---|---|---:|---:|:-:|")
    for fg_name, bg_name, need, ctx in PAIRS:
        bg = colour(bg_name)
        fg = colour(fg_name)
        if fg_name != "#FOCUS" and parse(v["wcf" + fg_name])[3] < 1:
            fg = over(parse(v["wcf" + fg_name]), bg)
        r = ratio(fg, bg)
        if need is None:
            verdict = "info"
        elif r >= need:
            verdict = "ok"
        else:
            verdict = "FAIL"
            failures += 1
        fgl = "Fokus" if fg_name == "#FOCUS" else fg_name
        if markdown:
            print(f"| `{fgl}` {hexc(fg)} | `{bg_name}` {hexc(bg)} | {ctx} | {r:.2f} | {need or '–'} | {verdict} |")
        else:
            print(f"{verdict:4}  {r:5.2f}  {fgl:30} on {bg_name:32} ({ctx})")
    print(f"\n{len(PAIRS)} pairs, {failures} failing" if not markdown else f"\n{len(PAIRS)} Paare, {failures} unter Soll")
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
