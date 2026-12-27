<?php

/**
 * Läuft zwischen objectType.xml und box.xml. Der Core liest Boxen aus der Datenbank, Objekttypen aber aus einem
 * Zwischenspeicher, den er erst am Ende der Installation leert. Ohne diesen Schritt findet eine Anfrage in der
 * Zwischenzeit die neue Box ohne Controller: Fehler 500 auf dem Dashboard (gemessen 2026-12-27, docs/slideshow-package.md).
 */

use wcf\data\object\type\ObjectTypeEditor;

ObjectTypeEditor::resetCache();
