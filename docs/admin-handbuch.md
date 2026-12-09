# Admin-Handbuch

Dieses Handbuch beschreibt alle Aufgaben, die Administratoren im Contao-Backend rund um das Tippspiel erledigen. Für Tipper gibt es ein eigenes [Benutzerhandbuch](benutzerhandbuch.md). Die Bilder zeigen eine Testinstallation mit erfundenen Beispieldaten.

## Inhaltsverzeichnis

- [Überblick: die Verwaltung](#überblick-die-verwaltung)
- [Einmalige Einrichtung](#einmalige-einrichtung)
- [Eine neue Saison anlegen](#eine-neue-saison-anlegen)
- [Spielbetrieb](#spielbetrieb)
  - [Spielplan abgleichen](#spielplan-abgleichen)
  - [Ergebnisse korrigieren](#ergebnisse-korrigieren)
- [Bonusfragen](#bonusfragen)
- [Spielerkader und Spieler](#spielerkader-und-spieler)
- [Tipper verwalten](#tipper-verwalten)
- [Einsätze und Preise](#einsätze-und-preise)
- [Mitteilungen](#mitteilungen)
- [Punktabzüge in der Tabelle](#punktabzüge-in-der-tabelle)
- [Saisonabschluss](#saisonabschluss)
- [Automatik: Cron und Konsolenbefehle](#automatik-cron-und-konsolenbefehle)
- [Berechtigungen](#berechtigungen)
- [Fehlersuche](#fehlersuche)

## Überblick: die Verwaltung

Im Backend-Menü steht links unter **Tippspiel** der Eintrag **Verwaltung**. Er öffnet die zentrale Übersicht, von der aus alles erreichbar ist.

![Verwaltung](images/admin-verwaltung.jpg)

- **Saison:** Oben wählst du die Saison, auf die sich die Karten beziehen.
- **Hinweise:** Zähler für Dinge, die Aufmerksamkeit brauchen (Torschützen ohne Spieler, Vereine ohne Kürzel, Mitglieder, die auf Freischaltung warten) und die Zeitpunkte des letzten Spielplan-Abgleichs und Kader-Imports. Grün heißt „nichts zu tun".
- **Karten**, in fünf Gruppen:

| Gruppe | Karten |
|---|---|
| Spielbetrieb | Spiele, Spielplan abgleichen |
| Mitteilungen | Ranglisten-Mail senden, Rundmails senden |
| Bonus und Einsätze | Bonusfragen, Einsätze, Preise |
| Einrichtung der Saison | Vereine der Saison, Spielerkader, Punktabzüge, Einstellungen der Saison |
| Stammdaten | Alle Saisons, Vereine, Spieler |

Karten, für die ein Benutzer kein Modulrecht hat, werden ausgeblendet. Alle Bereiche zeigen eine Brotkrumen-Navigation („Verwaltung › …"), über die du zurückkommst.

## Einmalige Einrichtung

1. **Installation:** `composer require cgoit/contao-tippspiel-bundle`, danach `contao:migrate` ausführen (Datenbank) und den Cache leeren.
2. **Mails anlegen:** `vendor/bin/contao-console cgoit:tippspiel:setup-mails` legt die Standard-Benachrichtigungen im Notification Center an (Tipperinnerung, Rangliste, Registrierung, Freischaltung, Passwort vergessen, Kontaktformular). Das Notification Center ist Voraussetzung.
3. **Benachrichtigungen zuweisen:** Unter **System › Einstellungen › Tippspiel** wählst du für jede Mailart die passende Benachrichtigung aus.

   ![Einstellungen Tippspiel](images/admin-einstellungen.jpg)

   Dort stellst du auch ein:

   | Einstellung | Wirkung |
   |---|---|
   | Erinnerung: Vorlauf in Stunden | Wie lange vor dem ersten offenen Anstoß erinnert wird (Standard 24). Mehrere Werte durch Komma ergeben mehrere Erinnerungen. |
   | Ranglisten-Mail: Zeitpunkt / Uhrzeit | Sofort nach dem letzten Spiel oder am Folgetag zur gewählten Uhrzeit (Standard 08:00) |
   | Ranglisten-Mail: Anzahl Plätze | Plätze in der Mail (Standard 10) |
   | Seite Tippen / Seite Rangliste | Ziel der Links in den Mails |
   | Kader-Import abschalten | Schaltet den Cron und den Befehl für Spielerkader aus |
   | Standard-Styling abschalten | Lädt `frontend.css` nicht mehr, wenn dein Theme alles selbst gestaltet |

4. **Seiten und Inhalte:** Die Frontend-Elemente legst du wie gewohnt als Inhaltselemente (Gruppe „Tippspiel") und Frontend-Module an: Tippabgabe, Tippübersicht, Bonustipps, Saison-, Bonus-, Ewige Rangliste, Spieltagssieger, Siegerliste, Gewinne, Ligatabelle, Spielplan, Tipperübersicht, Mein Profil sowie die kompakten Module (Top-Rangliste, Spieltagssieger, Spieltag-Status, Einsatz-Hinweis).
5. **Mitgliedergruppe „Tipper"** anlegen und Seiten für die Tipper schützen. Anmelden, Registrieren, Impressum und Datenschutz bleiben öffentlich.
6. **Cron** einrichten, siehe [Automatik](#automatik-cron-und-konsolenbefehle).

## Eine neue Saison anlegen

Unter **Verwaltung › Alle Saisons** (oder der Karte „Einstellungen der Saison") verwaltest du die Saisons.

![Saisons](images/admin-saisons.jpg)

Mit **Neue Saison** legst du eine an. Die Maske hat mehrere Reiter:

![Saison bearbeiten](images/admin-saison-bearbeiten.jpg)

| Reiter | Inhalt |
|---|---|
| Saison | Bezeichnung, **Liga-Kennung** der Datenquelle (zum Beispiel `bl1`), Startjahr, Endjahr, Anzahl Spieltage, Spiele je Spieltag, **Aktiv** |
| Punkteberechnung | Berechnungsart und ihre Parameter; das Fragezeichen erklärt jede Art mit Beispielen |
| Spieltagsbonus | Bonuspunkte, benötigte Treffer, Mindestgenauigkeit eines Treffers |
| Spielerkader | Quelle für die Kader (Wikipedia-Seite) |
| Vereinstrends | Trends ein/aus, Schwellenwerte, frühester Spieltag |
| Einsätze und Gewinne | Einsatzhöhe und Verteilung des Potts |
| Meistersterne | Wer die Saison gewonnen hat |
| Weitere Regeln | Tippschluss-Vorlauf und weitere Optionen |

**Aktiv:** Nur die aktive Saison erscheint im Frontend. Pro Liga ist eine Saison aktiv; beim Saisonwechsel schaltest du die alte ab und die neue ein.

### Berechnungsarten

| Art | Wirkung |
|---|---|
| Klassisch | feste Punkte für Ergebnis-, Differenz- und Tendenztipp (Standard 4 / 3 / 2) |
| Klassisch ohne Differenz | wie klassisch, aber nur Ergebnis- und Tendenztipp |
| Tordifferenz | Tendenz mit Abzug der Differenz der Tordifferenzen |
| Torabweichung | Höchstpunkte minus Abweichung je Tor, mindestens die Mindestpunkte; exakter Tipp bekommt den Zuschlag |

Beispiel Torabweichung mit den Standardwerten (10 / 1 / 1 / 2): Ergebnis 3:2, Tipp 3:2 gibt 12 Punkte, Tipp 2:1 gibt 8, Tipp 1:0 gibt 6, falsche Tendenz gibt 0.

Das Regelwerk gilt **je Saison**, nicht global. Änderungen wirken auf alle Spiele der Saison, die Punkte werden neu berechnet.

### Spieltagsbonus

Wer an einem Spieltag mindestens die eingestellte Zahl von **Treffern** erreicht, bekommt die Bonuspunkte (Standard: 9 Treffer, 10 Punkte; 0 Treffer schaltet den Bonus ab). Gezählt werden Treffer mit der eingestellten Mindestgenauigkeit, nicht bloß abgegebene Tipps.

### Vereinstrends

Neben jedem Verein auf der Tippseite steht höchstens ein Trendtext („3 Niederlagen in Folge"). Die Schwellenwerte stellst du in der Saison ein; ein Trend erscheint nur, wenn der Verein am letzten berücksichtigten Spieltag gespielt hat.

## Spielbetrieb

### Spielplan abgleichen

Spielplan, Ergebnisse und Tore kommen aus **OpenLigaDB** (kostenlos, ohne Schlüssel). Der Abgleich läuft automatisch per Cron (alle 5 Minuten für aktive Saisons). Manuell:

- Karte **Spielplan abgleichen** in der Verwaltung, oder
- in der Spieleliste der Saison über **Spielplan importieren**, oder
- per Konsole: `vendor/bin/contao-console tippspiel:sync [Saison-ID] [--dry-run]`.

Beim ersten Lauf werden Vereine und Spiele angelegt; Vereine ordnest du nicht von Hand zu. Der Abgleich ist idempotent, verschobene Spiele und neue Anstoßzeiten werden übernommen, ein zweiter Lauf ändert nichts. Der Zeitpunkt des letzten Abgleichs steht in den Hinweisen der Verwaltung.

### Ergebnisse korrigieren

Karte **Spiele** öffnet die Spielliste der Saison, gefiltert nach Spieltag.

![Spiele](images/admin-spiele.jpg)

Mit dem Stift öffnest du ein Spiel. Dort kannst du Halbzeit- und Endstand sowie den Status setzen, mit einer Begründung. Eine manuelle Korrektur:

- wird als solche gekennzeichnet (Zeitpunkt, Benutzer, Grund, vorheriger Wert) und **vom Abgleich nicht überschrieben**;
- wirkt sofort auf Ranglisten, Tabellen und Trends;
- löst keine zweite Ranglisten-Mail aus;
- lässt sich mit „Korrektur aufheben" zurücknehmen, danach gilt beim nächsten Abgleich wieder der Wert der Datenquelle.

Ein laufendes oder beendetes Spiel nimmt keine Tipps mehr an, auch wenn die Anstoßzeit noch in der Zukunft liegt. Wird ein Spiel dagegen auf einen späteren Termin **verlegt**, öffnet die Tippabgabe wieder.

Weicht die Datenquelle später vom korrigierten Wert ab, wird das im Spiel angezeigt, aber nichts überschrieben. Der Filter „Manuell korrigiert" in der Liste zeigt alle Fälle. Ligen ohne Datenquelle pflegst du über **Neues Spiel** von Hand.

## Bonusfragen

Karte **Bonusfragen**: die Fragen einer Saison, sortierbar per Drag & Drop.

![Bonusfragen](images/admin-bonusfragen.jpg)

- **Frage hinzufügen** legt eine neue an.
- **Fragen der Vorsaison übernehmen** kopiert Fragen samt Punktstufen (ohne Lösungen und Tipps). Spieltage bleiben erhalten, feste Daten wandern um ein Jahr.
- Das grüne Häkchen schaltet eine Frage aktiv oder inaktiv.

![Bonusfrage bearbeiten](images/admin-bonusfrage-bearbeiten.jpg)

Eine Frage hat:

| Feld | Bedeutung |
|---|---|
| Frage | der Fragetext |
| Antworttyp | **Verein** (Auswahl) oder **Spieler** (Namensfeld, bei Torschützenkönig erst Verein, dann Spieler) |
| Anzahl Antworten | zum Beispiel 2 bei „Welche beiden Vereine steigen ab?" |
| Ende der Frage | Tippschluss, als **Spieltag** oder als festes **Datum** (Datum geht vor) |
| Wirksam ab Spieltag | ab diesem Spieltag zählen die Punkte in Saison- und Bonus-Rangliste |

Über die Unterelemente der Frage pflegst du:

- **Punktstufen:** Je Stufe ein Stichtag und die Punkte. Gewertet wird die **erste Stufe, deren Stichtag nach dem Abgabezeitpunkt liegt**. Beispiel: 07.08. gibt 60 Punkte, 16.10. gibt 30, 15.01. gibt 15, danach 0. Auch Stichtage lassen sich als Spieltag angeben. Frühes Tippen lohnt sich; wer die Antwort ändert, setzt den Abgabezeitpunkt neu.
- **Lösung(en):** Solange keine Lösung eingetragen ist, gibt es keine Punkte. Mehrere richtige Lösungen sind möglich, jede Antwort wird einzeln gewertet. „Wirksam ab Spieltag" kannst du jederzeit anpassen, etwa bei „erste Trainerentlassung".

Antworten anderer Tipper sehen Mitspieler erst nach dem Ende der Frage; ab dem letzten Stichtag ist die Eingabe gesperrt.

## Spielerkader und Spieler

Spielerfragen (zum Beispiel Torschützenkönig) brauchen die Kader der Vereine.

![Spielerkader](images/admin-spielerkader.jpg)

- **Quelle:** Je Verein und Saison hinterlegst du in der Saison (Reiter „Spielerkader") die Wikipedia-Seite. Der Import läuft täglich per Cron (04:30) oder per `vendor/bin/contao-console tippspiel:squad [Saison-ID]`. Die Karte **Spielerkader** zeigt das Ergebnis je Verein.
- **Lizenz:** Kaderdaten stammen aus Wikipedia (CC BY-SA 4.0). Bei Karten mit Spieler-Antworten erscheint deshalb automatisch ein Quellen- und Lizenzhinweis mit Link; wird nichts importiert, erscheint er nicht.
- **Abschalten:** Unter Einstellungen „Kader-Import abschalten" – dann gibt es bei Spielerfragen keine Auswahlliste, sondern ein freies Eingabefeld.

Die **Spielerliste** (Karte „Spieler") ist die Stammdatenliste.

![Spieler](images/admin-spieler.jpg)

- Rot markierte Einträge sind **nicht zugeordnet**: Die Datenquelle kennt keinen passenden Torschützen. Dem Spieler ordnest du eine oder mehrere **Kennungen** (Quell-IDs) zu, damit Tore korrekt gezählt werden. Das gilt zum Beispiel bei Spielern mit mehreren Schreibweisen oder Wechseln.
- Filter nach Verein, Suche nach Vornamen/Namen und Sortierung (zum Beispiel nach Anzeigename) helfen beim Finden.
- **Ohne Zuordnung** zeigt nur Spieler ohne Kennung. Der Hinweis „Torschützen ohne Spieler" in der Verwaltung zählt offene Fälle.

## Tipper verwalten

Tipper sind normale Contao-Mitglieder in der Gruppe „Tipper". Zusätzlich gibt es im Reiter **Tippspiel** des Mitglieds:

![Mitglied bearbeiten](images/admin-mitglied.jpg)

| Feld | Bedeutung |
|---|---|
| Wartet auf Freischaltung | selbst registriert, aber noch nicht zugelassen; das Konto bleibt deaktiviert, bis es freigeschaltet wird |
| Muss Einsatz zahlen | abwählen für Mitglieder, die nicht mitzahlen (zum Beispiel Admin) |
| Tipperinnerung per Mail / Ranglisten-Mail | persönliche Mail-Einstellungen, Standard ja |

**Registrierung freischalten:**

1. Bei jeder Registrierung bekommst du eine Mail („Admin: neue Registrierung"); in der Verwaltung zählt der Hinweis „Mitglieder warten auf Freischaltung".
2. Mitgliederliste öffnen, Filter **Wartet auf Freischaltung** setzen.
3. Konto aktivieren (Gruppe „Tipper" zuweisen). Der Tipper bekommt automatisch eine Mail, dass er sich anmelden kann.
4. Ablehnen: Konto löschen. Tipps und Ranglisten bleiben unberührt, nicht freigeschaltete Konten tauchen nirgends auf.

Mitglieder, die nicht mehr mitspielen, **deaktivierst** du, statt sie zu löschen; so bleiben ihre Namen in Historie und ewiger Rangliste stehen. Löschst du ein Mitglied wirklich, bleiben seine Tipps und Einsätze für die Wertung erhalten, angezeigt wird aber „– gelöschter Tipper –", und seine Einträge in den Mailprotokollen werden entfernt.

## Einsätze und Preise

In den Saison-Einstellungen (Reiter „Einsätze und Gewinne") legst du den Einsatz fest und wie der Pott verteilt wird. Zwei Karten helfen im Alltag:

- **Einsätze:** Liste der Tipper mit Zahlungsstatus. Wer bezahlt hat, wird abgehakt; wer noch nicht gezahlt hat, sieht im Frontend einen Hinweis (Modul „Einsatz-Hinweis"). Wer nach dem Zahlen deaktiviert wird, zählt für Einsätze und Pott weiter mit.
- **Preise:** Gewinn je Platz. Das Frontend rechnet daraus mit dem aktuellen Stand die Auszahlung je Platz vor.

Die Seite „Gewinne" im Frontend zeigt Spielerzahl, Einsatz, Pott und Verteilung.

## Mitteilungen

### Rundmails

Karte **Rundmails senden** (Verwaltung › Rundmails).

![Rundmails](images/admin-rundmails.jpg)

1. **Neue Rundmail:** Betreff und Text erfassen, Empfängerkreis wählen (**alle aktiven Tipper** oder **alle Tipper in der Datenbank**).
2. Beim Versenden fragt Contao mit der Empfängerzahl zurück. Erst nach Bestätigung geht es los.
3. Jede Mail geht einzeln raus (keine offene Verteilerliste), die Anrede per Platzhalter. Der Versand läuft über die Warteschlange; ein fehlerhafter Empfänger stoppt den Lauf nicht.
4. Eine Rundmail gilt schon beim Start des Versands als versendet, damit sie nie doppelt rausgeht. Bricht der Lauf ab, steht „Versand nicht abgeschlossen" im Protokoll und die Empfängerzahl zeigt, wie weit er kam; für den Rest legst du eine neue Rundmail an. Das **Versandprotokoll** zeigt Zeit, Benutzer, Empfängerzahl und Fehler je Empfänger. Mitglieder ohne E-Mail-Adresse oder mit deaktiviertem Konto werden übersprungen und protokolliert. Ein Datensatz wird nur einmal versendet.

### Ranglisten-Mail

Wird nach Spieltagsende automatisch versendet (Zeitpunkt in den Einstellungen). Ein Spieltag mit verlegten Spielen löst erst aus, wenn alle Spiele beendet sind. Mit der Karte **Ranglisten-Mail senden** stößt du den Versand für den letzten gewerteten Spieltag von Hand an; jeder Tipper bekommt je Spieltag genau eine Mail, auch bei später korrigiertem Ergebnis.

### Tipperinnerung und Tippbestätigung

Die Erinnerung geht automatisch an alle aktiven Tipper, die für den kommenden Spieltag noch nicht alles getippt haben. Die Bestätigung geht nach jeder Tippabgabe an den Tipper; ohne zugewiesene Benachrichtigung wird nichts versendet. Texte, Betreff und Gateway pflegst du im Notification Center, das Tippspiel liefert Standardtexte mit.

## Punktabzüge in der Tabelle

Karte **Punktabzüge** (in der Saison: Punktkorrekturen): Hier erfasst du Abzüge oder Korrekturen für **Vereine** in der Ligatabelle, zum Beispiel wegen eines Lizenzverstoßes. Sie gehen in die Tabelle ein und ändern die Reihenfolge nach Punkten, Tordifferenz und Toren.

## Saisonabschluss

1. Letzte Ergebnisse abgleichen, Bonusfragen **lösen**.
2. Unter **Meistersterne** den Meister eintragen. Ist das Feld leer, wird der Erste der Rangliste vorgeschlagen; bei Punktgleichheit sind mehrere Meister möglich. Die Sterne erscheinen in Ranglisten und Tipperübersicht.
3. **Solange die Saison noch aktiv ist:** die Einsatzliste einmal öffnen, Einsätze und Gewinnbeträge prüfen, notieren und auszahlen, Gewinner informieren (Rundmail).
4. Saison auf **inaktiv** stellen. Damit ist sie eingefroren: Es zählt nur noch die gespeicherte Einsatzliste, neue Mitglieder ändern nichts mehr, und die Seite „Gewinne" zeigt für diese Saison keine Beträge mehr (die Reihenfolge steht in Rang- und Siegerliste). Danach neue Saison anlegen und Bonusfragen aus der Vorsaison übernehmen.

## Automatik: Cron und Konsolenbefehle

Das Tippspiel nutzt den Contao-Cron. Er muss auf dem Server laufen (`vendor/bin/contao-console contao:cron`, jede Minute, oder der Poor-Man's-Cron von Contao).

| Aufgabe | Intervall | Befehl für den Handbetrieb |
|---|---|---|
| Spielplan und Ergebnisse abgleichen | alle 5 Minuten | `tippspiel:sync [Saison-ID] [--dry-run]` |
| Spielerkader importieren | täglich 04:30 | `tippspiel:squad [Saison-ID]` |
| Mails versenden (Erinnerung, Rangliste) | alle 10 Minuten | – |
| Standard-Benachrichtigungen anlegen | einmalig | `cgoit:tippspiel:setup-mails` |

Alle Befehle starten mit `vendor/bin/contao-console` (bzw. `php bin/console`).

## Berechtigungen

Jeder Bereich ist ein eigenes Backend-Modul (Saisons, Vereine, Spieler, Rundmails und weitere). In der Benutzergruppe vergibst du die Rechte feingranular; Karten in der Verwaltung ohne Modulrecht werden ausgeblendet. Die manuelle Ergebniskorrektur ist Admins vorbehalten.

## Fehlersuche

| Beobachtung | Ursache und Abhilfe |
|---|---|
| Ergebnisse fehlen | Cron läuft nicht, oder die Liga-Kennung der Saison stimmt nicht. Mit `tippspiel:sync --dry-run` prüfen; Zeitpunkt des letzten Abgleichs steht in der Verwaltung. |
| Torschützenkönig wird nicht gewertet | Torschützen sind keinem Spieler zugeordnet: Hinweis „Torschützen ohne Spieler" in der Verwaltung, Kennungen in der Spielerliste ergänzen. |
| Kein Kader-Import | Wikipedia-Seite in der Saison hinterlegt? Kader-Import in den Einstellungen nicht abgeschaltet? Befehl `tippspiel:squad` im Handbetrieb testen. |
| Keine Mails | Benachrichtigung in den Einstellungen zugewiesen? Gateway im Notification Center ok? Cron läuft? Der Tipper hat die Mailart im Profil abgewählt? |
| Verein ohne Kürzel | Hinweis in der Verwaltung; Kürzel in der Vereinsliste ergänzen (sie erscheinen in der Tippübersicht). |
| Seite sieht „nackt" aus | „Standard-Styling abschalten" ist gesetzt, aber das Theme bringt keine eigenen Tippspiel-Stile mit. |
