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
    # SCSS-Tokens ($…) aus src/scss/_variables.scss (Phase 5, Forenlisten). Pergament: Rückfallfarbe der Textur;
    # die Textur selbst prüft scripts/make-derivatives.py gegen das dunkelste Prozent ihrer Pixel.
    ("$lo-parchment-ink", "$lo-parchment-bg", T, "Pergament: Text"),
    ("$lo-parchment-dimmed", "$lo-parchment-bg", T, "Pergament: gedimmter Text"),
    ("$lo-parchment-link", "$lo-parchment-bg", T, "Pergament: Link"),
    ("$lo-parchment-ink", "$lo-parchment-bg+hover", T, "Pergament :hover: Text"),
    ("$lo-parchment-dimmed", "$lo-parchment-bg+hover", T, "Pergament :hover: gedimmter Text"),
    ("$lo-parchment-link", "$lo-parchment-bg+hover", T, "Pergament :hover: Link"),
    # 1.1.9: Werkbank (Farben gelten auch ohne :hover, dort ist der Kontrast höher)
    ("$lo-coin-gold", "$lo-parchment-bg+hover", T, "Werkbank :hover: Gold"),
    ("$lo-coin-silver", "$lo-parchment-bg+hover", T, "Werkbank :hover: Silber"),
    ("$lo-coin-copper", "$lo-parchment-bg+hover", T, "Werkbank :hover: Kupfer"),
    ("$lo-gain", "$lo-parchment-bg+hover", T, "Werkbank :hover: Zuwachs"),
    ("$lo-item-rare", "$lo-parchment-bg+hover", T, "Werkbank :hover: Gegenstand selten"),
    ("$lo-item-epic", "$lo-parchment-bg+hover", T, "Werkbank :hover: Gegenstand episch"),
    ("$lo-item-legendary", "$lo-parchment-bg+hover", T, "Werkbank :hover: Gegenstand legendär"),
    ("$lo-node-icon-fg", "$lo-node-icon-unread", U, "Forensymbol ungelesen"),
    ("$lo-node-icon-fg", "$lo-node-icon-read", U, "Forensymbol gelesen"),
    ("$lo-node-icon-unread", "$lo-parchment-bg", U, "Plakette ungelesen vs. Pergament"),
    ("$lo-node-icon-read", "$lo-parchment-bg", U, "Plakette gelesen vs. Pergament"),
    ("$lo-category-text", "$lo-category-bg-top", T, "Kategoriekopf (helle Kante)"),
    ("$lo-category-text", "$lo-category-bg-bottom", T, "Kategoriekopf (dunkle Kante)"),
    ("#FOCUS", "$lo-parchment-bg", I, "Fokusring auf Pergament (eigener dunkler Ring, siehe unten)"),
    ("$lo-parchment-ink", "$lo-parchment-bg", U, "Fokusring auf Pergament (Tintenfarbe)"),
    # Prism-Tokenfarben in .codeBox (Werte des dunklen Core-Schemas, src/scss/_messages.scss) auf der Codefläche
    ("#8292a2", "$lo-code-bg", T, "Code: Kommentar/Prolog/Doctype/CDATA"),
    ("#f8f8f2", "$lo-code-bg", T, "Code: Satzzeichen/Operator/Entity/URL/Variable"),
    ("#f92672", "$lo-code-bg", T, "Code: Property/Tag/Konstante/Symbol/deleted"),
    ("#ae81ff", "$lo-code-bg", T, "Code: Boolean/Zahl"),
    ("#a6e22e", "$lo-code-bg", T, "Code: Selektor/Attributname/String/Char/Builtin/inserted"),
    ("#e6db74", "$lo-code-bg", T, "Code: At-Rule/Attributwert/Funktion/Klassenname"),
    ("#66d9ef", "$lo-code-bg", T, "Code: Schlüsselwort"),
    ("#fd971f", "$lo-code-bg", T, "Code: Regex/important"),
    # Phase 6: Formularzustände, Schaltflächen, Fehlerseite
    ("$lo-form-error", "ContentContainerBackground", T, "Formular: Beschriftung im Fehlerzustand"),
    ("$lo-form-success", "ContentContainerBackground", T, "Formular: Beschriftung im Erfolgszustand"),
    # Phase 8b: Pflichtfeld-Sternchen (.formFieldRequired; Core hell #cc0001 = 3,03 : 1 gemessen)
    ("$lo-form-error", "ContentBackground", T, "Formular: Pflichtfeld-Sternchen auf Seitengrund"),
    ("StatusErrorText", "StatusErrorBackground", T, "Formular: Fehlermeldung unter dem Feld (.innerError)"),
    # Phase 8: Schaltflächen nach Mockup (Verlaufsfläche als SVG): Text gegen beide Verlaufsenden
    ("ButtonText", "$lo-btn-top", T, "Schaltfläche (Verlauf oben)"),
    ("ButtonText", "$lo-btn-bottom", T, "Schaltfläche (Verlauf unten)"),
    ("ButtonTextActive", "$lo-btn-hover-top", T, "Schaltfläche :hover (Verlauf oben)"),
    ("ButtonTextActive", "$lo-btn-hover-bottom", T, "Schaltfläche :hover (Verlauf unten)"),
    ("ButtonPrimaryText", "$lo-btn-primary-top", T, "Primärschaltfläche (Verlauf oben)"),
    ("ButtonPrimaryText", "$lo-btn-primary-bottom", T, "Primärschaltfläche (Verlauf unten)"),
    ("ButtonPrimaryTextActive", "$lo-btn-primary-hover-top", T, "Primärschaltfläche :hover (Verlauf oben)"),
    ("ButtonPrimaryTextActive", "$lo-btn-primary-hover-bottom", T, "Primärschaltfläche :hover (Verlauf unten)"),
    ("ButtonDisabledText", "$lo-btn-disabled-top", I, "deaktiviert, Verlauf oben (ausgenommen)"),
    ("$lo-focus-color-inset", "$lo-btn-top", U, "innerer Fokusrahmen auf Schaltfläche"),
    ("$lo-focus-color-inset", "$lo-btn-hover-top", U, "innerer Fokusrahmen auf Schaltfläche :hover"),
    ("$lo-focus-color-inset", "$lo-btn-primary-top", U, "innerer Fokusrahmen auf Primärschaltfläche"),
    ("$lo-focus-color-inset", "$lo-btn-primary-hover-top", U, "innerer Fokusrahmen auf Primärschaltfläche :hover"),
    ("$lo-btn-stroke-bottom", "ContentContainerBackground", U, "Schaltflächenkontur (unten) vs. Container"),
    ("$lo-btn-primary-stroke-bottom", "ContentContainerBackground", U, "Primärkontur (unten) vs. Container"),
    ("#ffffff", "$lo-btn-success-top", T, "Schaltfläche loButton--success (Verlauf oben)"),
    ("#ffffff", "$lo-btn-success-bottom", T, "Schaltfläche loButton--success (Verlauf unten)"),
    ("$lo-ink", "$lo-btn-warning-top", T, "Schaltfläche loButton--warning (Verlauf oben)"),
    ("$lo-ink", "$lo-btn-warning-bottom", T, "Schaltfläche loButton--warning (Verlauf unten)"),
    ("#ffffff", "$lo-btn-danger-top", T, "Schaltfläche loButton--danger (Verlauf oben)"),
    ("#ffffff", "$lo-btn-danger-bottom", T, "Schaltfläche loButton--danger (Verlauf unten)"),
    ("$lo-red", "ContentContainerBackground", U, "Fehlerseite: Symbol"),
    ("ButtonPrimaryText", "ButtonPrimaryBackground", T, "Seitennavigation: aktuelle Seite"),
    # "Name@$token": Vordergrund mit der Deckkraft aus dem SCSS-Token über den Hintergrund gelegt
    ("ContentText@$lo-signature-opacity", "ContentContainerBackground", T, "Signatur: Text (Deckkraft)"),
    ("ContentLink@$lo-signature-opacity", "ContentContainerBackground", T, "Signatur: Link (Deckkraft)"),
    # Phase 7 Nachtrag: Boxen auf Pergament – Rang-Plakette ohne Farbklasse dunkel abgesetzt
    ("$lo-parchment", "$lo-steel", T, "Box auf Pergament: Rang-Plakette"),
    # 1.0.5: Tabellenkopf im Artikel (Pergamentblatt) wie im Beitrag
    ("$lo-parchment", "$lo-steel", T, "Artikel: Tabellenkopf"),
    # 1.0.6: Plakette auf dem Kartenbild, 2px Ring in Schriftfarbe (--color) und 1px Tintenring außen. Gegen eine
    # beliebige Bildfarbe ist das größere der Verhältnisse (heller Ring, dunkler Rand) mindestens die Wurzel aus
    # hell : dunkel; ≥ 3 : 1 verlangt daher ≥ 9 : 1. Grün/Rot: --color der Core-Klassen (ui/badge.scss).
    ("$lo-parchment-bg", "$lo-parchment-ink", 9.0, "Artikelkarte: Plakette auf Bild (Ring : Tinte, Soll √9 = 3)"),
    ("#eeffee", "$lo-parchment-ink", 9.0, "Artikelkarte: Plakette .green auf Bild (Ring : Tinte)"),
    ("#ffeeee", "$lo-parchment-ink", 9.0, "Artikelkarte: Plakette .red auf Bild (Ring : Tinte)"),
    # 1.1.4: Teaser-Slideshow, Auswahlbalken auf Pergament
    ("$lo-parchment-dimmed", "$lo-parchment-bg", U, "Slideshow: Auswahlbalken"),
    ("$lo-red-dark", "$lo-parchment-bg", U, "Slideshow: Auswahlbalken aktiv/:hover"),
    # 1.0.3: Überschriften im Boxinhalt (Kartentitel der Core-Box „Artikel“), --wcfContentHeadline* in lo-box-parchment
    ("$lo-parchment-ink", "$lo-parchment-bg", T, "Box auf Pergament: Überschrift/Kartentitel"),
    ("$lo-parchment-link", "$lo-parchment-bg", T, "Box auf Pergament: Kartentitel :hover"),
    # Phase 8c: Beiträge auf Pergament ("Fläche+$token" = Overlay-Token über der Fläche)
    ("$lo-parchment-ink", "$lo-parchment-bg+$lo-post-sidebar-veil", T, "Beitrag: Autorenspalte Text"),
    ("$lo-parchment-dimmed", "$lo-parchment-bg+$lo-post-sidebar-veil", T, "Beitrag: Autorenspalte gedimmt (Credits)"),
    ("$lo-parchment-link", "$lo-parchment-bg+$lo-post-sidebar-veil", T, "Beitrag: Autorenspalte Benutzername"),
    ("$lo-parchment-ink", "$lo-parchment-bg+$lo-post-sidebar-veil", U, "Beitrag: Fokusring in der Autorenspalte"),
    ("$lo-parchment-ink", "$lo-parchment-bg+$lo-post-zebra", T, "Beitrag: Tabellenzeile (Zebra)"),
    ("$lo-parchment-link", "$lo-parchment-bg+$lo-post-zebra", T, "Beitrag: Link in Tabellenzeile (Zebra)"),
    ("$lo-parchment-ink@$lo-signature-opacity-parchment", "$lo-parchment-bg", T, "Beitrag: Signatur Text (Deckkraft)"),
    ("$lo-parchment-link@$lo-signature-opacity-parchment", "$lo-parchment-bg", T, "Beitrag: Signatur Link (Deckkraft)"),
    ("$lo-red-dark", "$lo-parchment-bg+$lo-post-meter-track", U, "Beitrag: Umfragebalken vs. Bahn"),
    ("$lo-post-meter-track", "$lo-parchment-bg", I, "Beitrag: Umfrage-Balkenbahn vs. Pergament (dekorativ)"),
    ("$lo-red-dark", "$lo-parchment-bg+hover", I, "Beitrag: Zitatkante (dekorativ, Zitat hat Symbol und Titel)"),
    ("$lo-btn-bottom", "$lo-parchment-bg", U, "Beitrag: Schaltflächenfüllung (unten) vs. Pergament"),
    ("$lo-btn-primary-bottom", "$lo-parchment-bg", U, "Beitrag: Primärfüllung (unten) vs. Pergament"),
    ("$lo-gold", "$lo-steel", T, "Beitrag: Erwähnung (Marke)"),
    ("$lo-gold-light", "$lo-steel", T, "Beitrag: Erwähnung :hover"),
    ("$lo-steel", "$lo-parchment-bg", U, "Beitrag: Erwähnungsmarke vs. Pergament"),
    # Phase 8a-2: Hauptnavigation als Reiter (Text gegen beide Verlaufsenden) und Kopfsuche als Feld mit Metallrand
    ("HeaderMenuLink", "$lo-nav-tab-top", T, "Reiter (Verlauf oben)"),
    ("HeaderMenuLink", "$lo-nav-tab-bottom", T, "Reiter (Verlauf unten)"),
    ("HeaderMenuLinkActive", "$lo-nav-tab-hover-top", T, "Reiter :hover/geöffnet (oben)"),
    ("HeaderMenuLinkActive", "$lo-nav-tab-hover-bottom", T, "Reiter :hover/geöffnet (unten)"),
    ("HeaderMenuLinkActive", "$lo-nav-tab-active-top", T, "aktiver Reiter (oben)"),
    ("HeaderMenuLinkActive", "$lo-nav-tab-active-bottom", T, "aktiver Reiter (unten)"),
    ("HeaderMenuLinkActive", "$lo-obsidian", T, "Zähler im aktiven Reiter"),
    ("$lo-nav-tab-active-stroke-top", "$lo-steel", U, "aktiver Reiter: Kontur vs. Leiste"),
    ("$lo-nav-tab-hover-stroke-top", "$lo-steel", U, "Reiter :hover: Goldkontur vs. Leiste"),
    ("$lo-nav-tab-active-top", "$lo-nav-tab-top", I, "aktiver vs. inaktiver Reiter (Fläche oben; zusätzlich Kontur)"),
    ("$lo-nav-tab-stroke-top", "$lo-steel", I, "inaktiver Reiter: Kontur vs. Leiste (dekorativ, Beschriftung trägt)"),
    ("#FOCUS", "$lo-steel", U, "Fokusring um Reiter (liegt auf der Leiste)"),
    ("HeaderMenuLink", "$lo-nav-bar-body", T, "Benutzerleiste auf Leistenkörper (Rückfall ohne Textur; gerendert gemessen)"),
    ("HeaderSearchBoxText", "$lo-search-fill-bottom", T, "Kopfsuche: Eingabe"),
    ("HeaderSearchBoxTextActive", "$lo-search-fill-bottom", T, "Kopfsuche: Eingabe (Fokus)"),
    ("HeaderSearchBoxPlaceholder", "$lo-search-fill-bottom", T, "Kopfsuche: Platzhalter"),
    ("HeaderMenuLink", "$lo-search-fill-bottom+$lo-search-segment-hover", T, "Kopfsuche: Bereichsauswahl/Lupe :hover"),
    ("$lo-search-rim-bottom", "$lo-obsidian", U, "Kopfsuche: Metallrand (unten) vs. Seitengrund"),
    ("$lo-search-rim-bottom", "$lo-search-fill-bottom", U, "Kopfsuche: Metallrand (unten) vs. Feld"),
    ("$lo-gold", "$lo-obsidian", U, "Kopfsuche: Goldrand bei Fokus vs. Seitengrund"),
    ("$lo-focus-color-inset", "$lo-search-fill-bottom+$lo-search-segment-hover", U, "Kopfsuche: innerer Fokusrahmen"),
    # Phase 8a-5: Titelschild der Seitenleisten-Boxen (Bild; Rückfall ohne Bild = Boxfläche, gerendert auf dem Schild
    # gemessen) und Footer auf der Szene (Rückfall = Grundton, gerendert auf dem Bild gemessen)
    ("$lo-box-plate-text", "$lo-box-bg", T, "Seitenleiste: Titelschild Text (Rückfall ohne Bild)"),
    ("$lo-box-plate-text-hover", "$lo-box-bg", T, "Seitenleiste: Titelschild Link :hover (Rückfall ohne Bild)"),
    ("$lo-footer-link", "$lo-obsidian", T, "Footer: Link (Rückfall ohne Szene)"),
    ("$lo-footer-link-hover", "$lo-obsidian", T, "Footer: Link :hover (Rückfall ohne Szene)"),
    ("$lo-footer-text", "$lo-obsidian", T, "Footer: Text (Rückfall ohne Szene)"),
    # Fremdpaket „Gamification“ (_gamification.scss): Level-Ziffer (19 px, fett 700 – ab 14 pt = 18,67 px große Schrift;
# bis 0.6.34 18 px und damit fälschlich als groß eingestuft) gegen beide Enden je Stufe,
    # Name im Stahlfeld, Fortschrittsbalken (Kontur gegen Bahn, Bahn gegen Pergament)
    ("$lo-level-1-text", "$lo-level-1-a", U, "Gamification: Level-Ziffer Stufe 1 Leder (oben/links)"),
    ("$lo-level-1-text", "$lo-level-1-b", U, "Gamification: Level-Ziffer Stufe 1 Leder (unten)"),
    ("$lo-level-10-text", "$lo-level-10-a", U, "Gamification: Level-Ziffer Stufe 10 Eisen (oben/links)"),
    ("$lo-level-10-text", "$lo-level-10-b", U, "Gamification: Level-Ziffer Stufe 10 Eisen (unten)"),
    ("$lo-level-20-text", "$lo-level-20-a", U, "Gamification: Level-Ziffer Stufe 20 Bronze (oben/links)"),
    ("$lo-level-20-text", "$lo-level-20-b", U, "Gamification: Level-Ziffer Stufe 20 Bronze (unten)"),
    ("$lo-level-30-text", "$lo-level-30-a", U, "Gamification: Level-Ziffer Stufe 30 Bernstein (oben/links)"),
    ("$lo-level-30-text", "$lo-level-30-b", U, "Gamification: Level-Ziffer Stufe 30 Bernstein (unten)"),
    ("$lo-level-40-text", "$lo-level-40-a", U, "Gamification: Level-Ziffer Stufe 40 Silber (oben/links)"),
    ("$lo-level-40-text", "$lo-level-40-b", U, "Gamification: Level-Ziffer Stufe 40 Silber (unten)"),
    ("$lo-level-50-text", "$lo-level-50-a", U, "Gamification: Level-Ziffer Stufe 50 Gold (oben/links)"),
    ("$lo-level-50-text", "$lo-level-50-b", U, "Gamification: Level-Ziffer Stufe 50 Gold (unten)"),
    ("$lo-level-60-text", "$lo-level-60-a", U, "Gamification: Level-Ziffer Stufe 60 Rot (oben/links)"),
    ("$lo-level-60-text", "$lo-level-60-b", U, "Gamification: Level-Ziffer Stufe 60 Rot (unten)"),
    ("$lo-level-70-text", "$lo-level-70-a", U, "Gamification: Level-Ziffer Stufe 70 Blutrot (oben/links)"),
    ("$lo-level-70-text", "$lo-level-70-b", U, "Gamification: Level-Ziffer Stufe 70 Blutrot (unten)"),
    ("$lo-level-80-text", "$lo-level-80-a", U, "Gamification: Level-Ziffer Stufe 80 Obsidian/Rot (oben/links)"),
    ("$lo-level-80-text", "$lo-level-80-b", U, "Gamification: Level-Ziffer Stufe 80 Obsidian/Rot (unten)"),
    ("$lo-level-90-text", "$lo-level-90-a", U, "Gamification: Level-Ziffer Stufe 90 Obsidian/Gold (oben/links)"),
    ("$lo-level-90-text", "$lo-level-90-b", U, "Gamification: Level-Ziffer Stufe 90 Obsidian/Gold (unten)"),
    ("$lo-level-100-text", "$lo-level-100-a", U, "Gamification: Level-Ziffer Stufe 100 Rot–Gold (oben/links)"),
    ("$lo-level-100-text", "$lo-level-100-b", I, "Gamification: Stufe 100 rechtes Ende (Ziffer steht links)"),
    ("$lo-level-110-text", "$lo-level-110-a", U, "Gamification: Level-Ziffer Stufe 110 Gold–Rot (oben/links)"),
    ("$lo-level-110-text", "$lo-level-110-b", I, "Gamification: Stufe 110 rechtes Ende (Ziffer steht links)"),
    ("$lo-level-120-text", "$lo-level-120-a", U, "Gamification: Level-Ziffer Stufe 120 Blutrot–Obsidian (oben/links)"),
    ("$lo-level-120-text", "$lo-level-120-b", I, "Gamification: Stufe 120 rechtes Ende (Ziffer steht links)"),
    ("$lo-level-130-text", "$lo-level-130-a", U, "Gamification: Level-Ziffer Stufe 130 Bronze–Gold (oben/links)"),
    ("$lo-level-130-text", "$lo-level-130-b", I, "Gamification: Stufe 130 rechtes Ende (Ziffer steht links)"),
    ("$lo-level-140-text", "$lo-level-140-a", U, "Gamification: Level-Ziffer Stufe 140 Obsidian–Gold (oben/links)"),
    ("$lo-level-140-text", "$lo-level-140-b", I, "Gamification: Stufe 140 rechtes Ende (Ziffer steht links)"),
    ("$lo-gold-light", "$lo-steel", T, "Gamification: Name im Stahlfeld"),
    ("$lo-gold", "$lo-steel", T, "Gamification: Name im Stahlfeld :hover"),
    ("$lo-gold-light", "$lo-level-seal-a", T, "Gamification: Ziffer im Siegel am Avatar (oben)"),
    ("$lo-gold-light", "$lo-level-seal-b", T, "Gamification: Ziffer im Siegel am Avatar (unten)"),
    ("$lo-meter-fill-edge", "$lo-meter-track", U, "Gamification: Balkenkontur vs. Bahn"),
    ("$lo-meter-fill-b", "$lo-meter-track", I, "Gamification: Balkenfüllung (unten) vs. Bahn (Kontur trägt)"),
    ("$lo-meter-track", "$lo-parchment-bg", U, "Gamification: Bahn vs. Pergament"),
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


def scss_tokens():
    text = (ROOT / "src/scss/_variables.scss").read_text(encoding="utf-8")
    tokens = {}
    for m in re.finditer(r"^(\$lo-[a-z0-9-]+):\s*(#[0-9a-fA-F]{6}|rgba\([^)]*\)|0?\.\d+|1)\s*;", text, re.M):
        tokens[m.group(1)] = m.group(2)
    # Verweise auf andere Tokens ($lo-a: $lo-b;) auflösen
    for m in re.finditer(r"^(\$lo-[a-z0-9-]+):\s*(\$lo-[a-z0-9-]+)\s*;", text, re.M):
        if m.group(2) in tokens:
            tokens[m.group(1)] = tokens[m.group(2)]
    return tokens


def main():
    tree = ET.parse(ROOT / "src/style/variables.base.xml")
    v = {e.get("name"): e.text for e in tree.getroot().findall("w:variable", NS)}
    page = parse(v["wcfContentBackground"])
    tok = scss_tokens()

    def raw(name):
        if name == "#FOCUS":
            return FOCUS
        if name.startswith("$"):
            return tok[name]
        if re.fullmatch(r"#[0-9a-fA-F]{6}", name):
            return name
        return v["wcf" + name]

    def colour(name):
        if name.endswith("+hover"):
            base = colour(name[: -len("+hover")])
            return over(parse(tok["$lo-parchment-hover"]), base)
        # "Fläche+$lo-token": halbtransparentes Overlay-Token über der Fläche (z. B. Autorenspalte im Beitrag)
        if "+$" in name:
            base_name, _, overlay = name.partition("+")
            return over(parse(tok[overlay]), colour(base_name))
        c = parse(raw(name))
        return over(c, page) if c[3] < 1 else c

    markdown = "--markdown" in sys.argv
    failures = 0
    if markdown:
        print("| Vordergrund | Hintergrund | Kontext | Verhältnis | Soll | Ergebnis |")
        print("|---|---|---|---:|---:|:-:|")
    for fg_name, bg_name, need, ctx in PAIRS:
        bg = colour(bg_name)
        fg_base, _, opacity_token = fg_name.partition("@")
        fg = colour(fg_base)
        if parse(raw(fg_base))[3] < 1:
            fg = over(parse(raw(fg_base)), bg)
        if opacity_token:
            fg = over(fg[:3] + (float(tok[opacity_token]),), bg)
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
