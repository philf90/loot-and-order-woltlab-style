# Test-Stub für den WoltLab-Kalender (nur lokale Tests)

**Nicht der WoltLab-Kalender und nie ausliefern.** Der echte Kalender (`com.woltlab.calendar`, proprietär) lässt sich
ohne Lizenz nicht herunterladen (Paketserver: HTTP 401, `docs/raids-plan.md` §2 Frage 6). Damit das Raid-Paket lokal
installiert und durchgespielt werden kann, bildet dieser Stub mit derselben Paketkennung nur die Schnittstelle nach,
die das Raid-Paket nutzt und die auf der Testinstanz in Templates und Skript beobachtet wurde
(`docs/raids-plan.md` §2): Klasse `calendar\data\event\date\EventDate` mit `getEvent()`, `getDecision()`,
`canViewParticipationList()`, `canAddParticipant()`; Termin mit `getCategory()` und `canEdit()`; Teilnehmer mit
`decision`, `participants`, `getUserProfile()`; Templates `event` (Events `eventData` in einer `<dl>`,
`afterMessageText`, Container `#calendarParticipationContainer`) und `eventDateParticipationForm` (Event
`eventDateParticipation`, Felder `#eventDateParticipationDecision`, `#eventDateParticipationCompanions`,
`#eventDateParticipationCompanionsContainer`, Knöpfe `eventDateParticipationUsername`); Skript-Ereignis
`Calendar.Event.Date.Participation.Manager`/`validate` mit `{ api, isValid }` vor dem Speichern, Speichern über den
Ajax-Proxy des Core (`calendar\data\event\date\EventDateAction`, Aktion `save`, wie auf der Testinstanz am
2026-12-14 beobachtet) und Ersetzen des Containers nach dem Speichern.

Stand 6.2.10 des Stubs (2026-12-26), an Terminen der Testinstanz gemessen: Anmeldeschluss
(`getParticipationEndTime()`, ohne Angabe der Beginn); danach kein Teilnahme-Knopf, Formular und Speichern für jeden
HTTP 403, auch für Administratoren und beim Eintragen anderer. Eintragen anderer über `username`; `decisionTime` am
Teilnehmer. Angenommen, nicht gesehen: `canRead()` am Termin.

Eigener Code, kein Quelltext des Kalenders. Was der Stub nicht prüfen kann: ob der echte Kalender sich genauso verhält
(Klassenname, Rückgabewerte, Zeitpunkt des Speicherns). Das klärt erst der Test auf der Testinstanz.

Bauen: `bash tests/raids/build-stub-calendar.sh` → `build/stub-calendar/com.woltlab.calendar_stub.tar.gz`.
