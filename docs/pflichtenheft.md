# Pflichtenheft — Tippspiel-Erweiterung für Contao 5

**Paket:** `cgoit/contao-tippspiel-bundle` · **Lizenz:** LGPL-3.0-or-later · **Status:** abgestimmt, Umsetzung nicht begonnen

---

## 1. Ziel

Eine Contao-5-Erweiterung, die ein Fußball-Tippspiel für eine feste Tippgruppe abbildet.
Benutzerverwaltung, Rechte, Inhaltspflege und Mailversand liefert Contao. Die Erweiterung
liefert Datenmodell, Punkteberechnung, Tippabgabe, Ranglisten, Tabellen, Bonusfragen,
Einsatzverwaltung und den Ergebnisabgleich mit einer externen Datenquelle.

### Randbedingungen

| Punkt | Festlegung |
|---|---|
| Contao | 5.7 LTS, Registrierung über Attribute, Twig-Templates |
| PHP | 8.4 oder neuer (Entwicklung auf 8.5), `declare(strict_types=1)`, vollständige Typangaben, PSR-4 |
| Datenbank | MariaDB 12, Schema über Contao-Migrationen bzw. Doctrine |
| Assets | Webpack Encore über `terminal42/contao-build-tools`, erst wenn Frontend-Assets anfallen |
| Mitspieler | etwa 15 bis 50 je Saison, Contao-Mitglieder (`tl_member`) |
| Liga | eine Liga je Saison; mehrere Saisons nacheinander, Historie bleibt erhalten |
| Eigenständigkeit | Das Projekt ist frei von Fremdcode und eigenständig lauffähig. Eine Veröffentlichung als Open-Source-Erweiterung ist denkbar: keine fest verdrahteten Gruppenspezifika, Regelwerk konfigurierbar, Texte übersetzbar |
| Sprache | Oberfläche Deutsch und Englisch (Contao-Sprachdateien) |

### Namensgebung

Bezeichner für Klassen, Felder und Tabellen sind sprechend und englisch
(`Season`, `Club`, `Fixture`, `Prediction`, …), Tabellen tragen das Präfix `tl_tippspiel_`.
Die Fachbegriffe in diesem Dokument sind deutsch; die Zuordnung steht in Abschnitt 4.

---

## 2. Nicht-Ziele

Bewusst **nicht** Teil der Erweiterung:

- [ ] Tippgruppen und Gruppenranglisten
- [ ] Forum
- [ ] Chat
- [ ] Shoutbox
- [ ] Support- bzw. Ticketsystem (dafür gibt es Mail)
- [ ] Internes Nachrichtensystem (Postfach zwischen Mitgliedern). Kontakt zum Betreiber läuft über das Kontaktformular (Abschnitt 5d), Nachrichten des Admins an Tipper über 5c a)
- [ ] News (Contao-Standard)
- [ ] Eigener Mobil-Zweig — die Oberfläche ist responsiv
- [ ] Besucherzähler und Protokolle zum Seitenaufruf
- [ ] **Eigene Caching-Schicht für Ranglisten.** Eine vollständige Ranglistenberechnung für
      etwa 16 Mitspieler dauert unter einer Sekunde; vorberechnete Tabellen samt
      Invalidierungslogik lösen ein Problem, das nicht besteht. Ranglisten werden bei Bedarf
      aus Tipps und Ergebnissen berechnet.

Spielerstammdaten sind **kein** Nicht-Ziel: Bonusfragen auf einzelne Spieler
(zum Beispiel Torschützenkönig) brauchen sie, in reduzierter Form (siehe 4.2).

---

## 3. Architektur

```
src/
  Model/             Contao-Modelle, nur wo gebraucht (Schema und Backend kommen aus `contao/dca/`)
  Repository/        Abfragen, keine Logik
  Scoring/           Punkteberechnung (frameworkfrei, ohne Datenbank, voll getestet)
  Ranking/           Ranglisten-Aufbau auf Basis von Scoring/
  Trend/             Vereinstrends (frameworkfrei)
  DataSource/        Client für die Datenquelle + Abgleich
  Controller/
    ContentElement/ #[AsContentElement]
    ContentElement/  #[AsContentElement]
  Command/           Import, Ergebnisabgleich
  EventListener/     #[AsCallback] für DCA-Hooks
contao/
  dca/               Backend-Definitionen
  languages/
config/
templates/           Twig, ohne Logik
```

**Leitregel:** `Scoring/` und `Trend/` kennen weder Contao noch Datenbank noch Doctrine.
Wertobjekte hinein, Punkte bzw. Texte heraus. Dies ist die Stelle, die bitgenau stimmen
muss, und sie ist deshalb ohne Framework testbar.

**Eine** Punkteberechnung, **ein** Begriff von „gültigem Ergebnis". Der Spielstatus
entscheidet, nicht ein Aufrufparameter: Spieltagsansicht, Saisonrangliste und
Ligatabelle rufen dieselbe Berechnung auf.

---

## 4. Datenmodell

### 4.1 Kern

| Entität | Fachbegriff | Felder (fachlich) |
|---|---|---|
| `Season` | Saison | Liga-Kennung der Datenquelle, Startjahr, Endjahr, Bezeichnung, Anzahl Spieltage, Spiele je Spieltag, aktiv, Regelwerk (siehe 6) |
| `Club` | Verein | Name, Kurzname, Logo, externe ID der Datenquelle |
| `SeasonClub` | Vereinszugehörigkeit | Verein ↔ Saison |
| `Fixture` | Spiel | Saison, Spieltag, Anstoß, Heimverein, Gastverein, Halbzeitstand, Endstand, Status, externe ID, manuelle Ergebniskorrektur (siehe 9.1) |
| `Prediction` | Tipp | Mitglied, Spiel, Tore Heim/Gast, Abgabezeitpunkt |
| `PointsAdjustment` | Korrektur | Saison, Mitglied oder Verein, Spieltag, Punkte, Grund (zum Beispiel Punktabzug in der Ligatabelle) |
| `SeasonChampion` | Saisonsieger | Saison, Mitglied, Platz |
| `Goal` | Tor | Spiel, Minute (kann fehlen), Zwischenstand, Torschütze (optional), begünstigte Seite, Merkmale Elfmeter / Eigentor / Nachspielzeit, externe ID |
| `ActiveOverride` | manuelle Aktivmarkierung | Saison, Mitglied (Ausnahme zur abgeleiteten Teilnahme, 5c) |
| `MailPreference` | Mailabo | Mitglied, Tipperinnerung ja/nein, Ranglisten-Mail ja/nein |
| `MailDispatch` | Versandprotokoll | Art, Saison/Spieltag, Mitglied, Zeitpunkt, Ergebnis — Grundlage der Idempotenz (5c) |

**Spielstatus:** Enum `FixtureStatus { Scheduled, Live, Finished }`. Halbzeit- und
Endergebnis sind getrennte Felder. Der Rohwert der Datenquelle wird nie unverändert als
Status gespeichert; ein Spiel bleibt nicht „live", nur weil die Quelle nichts mehr liefert.

### 4.2 Bonusfragen

Eine Frage kann mehrere Antworten verlangen („Welche beiden Vereine steigen ab?").

| Entität | Felder |
|---|---|
| `BonusQuestion` | Saison, Text, Typ (`club` \| `player`), Anzahl Antworten, **Ende der Frage** (Tippschluss), **wirksam ab Spieltag**, aktiv |
| `BonusSolution` | Frage, richtige Antwort (Verein oder Spielername); mehrere je Frage möglich (Absteiger, punktgleiche Torschützenkönige) |
| `BonusPrediction` | Mitglied, Frage, Position, Antwort (Verein oder Spielername als Text), **Abgabezeitpunkt** |
| `BonusPointsTier` | Frage, **Stichtag**, Punkte je richtigem Tipp — mehrere Zeilen je Frage (siehe 5a) |

Fragen, Lösungen und Tipps gehören zu einer Saison (und damit zu deren Liga). Es gibt keine
Spielerstammdaten: die Antwort „Spieler" ist ein Namensfeld (siehe 5a, Spielerfragen).

### 4.3 Einsätze und Gewinne

Einsätze und Gewinnverteilung sind echte Daten, keine Konfigurationsdatei.

| Entität | Felder |
|---|---|
| `SeasonStake` | Saison, Mitglied, Sollbetrag, Istbetrag, bezahlt am, Notiz |
| `PrizeScheme` | Saison, Verteilungsart (`percentage` \| `fixed`), Anzahl Gewinnränge |
| `PrizeRank` | Verteilung, Platz, Prozentsatz **oder** Festbetrag |
| `PrizeExtra` | Verteilung, Art (Spieltagssieg \| höchster Spieltag), Betrag, Teilungsregel |

Vorbelegung: Einsatz 20 €, sechs Gewinnränge, prozentual 35 / 20 / 15 / 12,5 / 10 / 7,5
(zusammen 100 %), Spieltagssieg und höchster Spieltag aus.

**Teilzahlungen** sind erlaubt: der Istbetrag darf unter dem Sollbetrag liegen und wird
über mehrere Eingänge geführt oder fortgeschrieben; „offen" ist die Differenz.

**Abnahmekriterien**

- [x] Backend-Liste je Saison: wer hat wie viel bezahlt, Summe, offene Posten
- [x] Plausibilitätsprüfung: Prozentsätze ergeben 100 %, Festbeträge ergeben die Einnahmen
      abzüglich Sonderpreise — mit verständlicher Fehlermeldung, nie stillschweigend falsch
- [x] Inhaltselement: Gewinnverteilung nach aktuellem Stand, eingeloggtes Mitglied hervorgehoben
- [x] Historie: abgeschlossene Saisons behalten ihre Verteilung, auch wenn sich das Schema ändert

---

## 5. Punkteberechnung — Spezifikation

### 5.1 Berechnungsart „Torabweichung"

Parameter und Standardwerte:

| Parameter | Standard |
|---|---|
| Höchstpunkte | 10 |
| Abzug je Tor Abweichung (Faktor) | 1 |
| Mindestpunkte (bei richtiger Tendenz) | 1 |
| Zuschlag für exakten Tipp | 2 |

Für einen Tipp mit richtiger Tendenz (richtiger Sieger bzw. Remis richtig getippt):

```
abweichung = |tore_heim − tipp_heim| + |tore_gast − tipp_gast|
punkte     = max(mindestpunkte, höchstpunkte − abweichung × faktor)
exakt:       punkte = höchstpunkte + zuschlag                  → 12
```

Falsche Tendenz: 0 Punkte.

| Ergebnis | Tipp | Abweichung | Punkte |
|---|---|---|---|
| 3:2 | 3:2 | 0 | 12 (exakt) |
| 3:2 | 2:1 | 2 | 8 |
| 3:2 | 1:0 | 4 | 6 |
| 2:1 | 0:3 | — | 0 (falsche Tendenz) |

### 5.2 Remis-Sonderfall

Ein Remis-Tipp auf ein Remis mit anderer Höhe wird nach der normalen Abweichungsformel
gewertet (3:3 gespielt, 1:1 getippt → Abweichung 4 → 6 Punkte). Im Klassikmodus (5.3) zählt
er als Differenztipp. Eine Einstellung dafür gibt es nicht.

### 5.3 Weitere Berechnungsarten

Für eine mögliche Veröffentlichung werden vier Berechnungsarten angeboten, für die Tippgruppe
zählt „Torabweichung":

| Art | Wirkung |
|---|---|
| `classic` | feste Punkte für Ergebnis-, Differenz- und Tendenztipp (Standard 4 / 3 / 2) |
| `classic_without_difference` | wie `classic`, aber nur Ergebnis- und Tendenztipp |
| `goal_difference` | Tendenz mit Abzug der Differenz der Tordifferenzen; bei einem Remis zählt stattdessen die Torabweichung nach 5.2 |
| `goal_deviation` | siehe 5.1 |

Begriffe: **Ergebnistipp** = exakt richtig; **Differenztipp** = richtiger Ausgang und gleiche
Tordifferenz, aber nicht exakt; **Tendenztipp** = nur richtiger Ausgang.

### 5.4 Spieltagsbonus

| Parameter | Standard |
|---|---|
| Bonuspunkte | 10 |
| Benötigte Treffer | 9 (0 = Bonus deaktiviert) |
| Mindestgenauigkeit eines Treffers | Tendenz (alternativ Differenz oder exakt) |

Wer an einem Spieltag mindestens 9 Tipps mit **richtiger Tendenz oder besser** getroffen hat,
bekommt 10 Zusatzpunkte. Gezählt werden **Treffer**, nicht abgegebene Tipps: alle Spiele
getippt zu haben genügt nicht.

> Diese Unterscheidung ist leicht zu übersehen, weil ein Bundesliga-Spieltag zufällig neun
> Spiele hat. Bei Ligen mit mehr Spielen je Spieltag reichen neun Treffer.

**Pflicht-Testfälle:** Spieltag mit 8 Treffern (9 Tipps abgegeben) → 0 Bonus;
Spieltag mit 9 Treffern → 10 Bonus; Spieltag mit 9 abgegebenen Tipps, davon 8 Treffer → 0 Bonus.

### 5.5 Gültiges Ergebnis

Ein Spiel zählt für die Punkteberechnung, wenn es einen Endstand hat. Für ein laufendes Spiel
wird der aktuelle Zwischenstand als vorläufig gewertet und in Ranglisten getrennt ausgewiesen.
Ein Halbzeitstand zählt nur, solange das Spiel `Live` ist — nie als Ersatz für ein fehlendes
Endergebnis eines nicht mehr laufenden Spiels.

### 5.6 Ligatabelle

Punkte je Sieg und Unentschieden sind konfigurierbar (Standard 3 / 1), Niederlage 0.
Reihenfolge: Punkte, Tordifferenz, erzielte Tore; Korrekturen aus `PointsAdjustment` werden
berücksichtigt.

**Abnahmekriterien**

- [x] `Scoring/` ohne Framework-Abhängigkeit; Eingabe: Ergebnis, Tipp, Regelwerk; Ausgabe: Punkte und Tippart
- [x] Alle vier Berechnungsarten umgesetzt
- [x] Regelwerk je Saison konfigurierbar, nicht global
- [x] Regressionstest grün (siehe 8)

---

### 5.7 Gleichstand in Ranglisten

Maßgeblich ist die Reihenfolge, in der die Altrangliste jahrelang entschieden hat (an 9542 gespeicherten
Ranglistenzeilen geprüft, Abweichung 0). Bei gleicher Punktzahl entscheidet in dieser Reihenfolge:

1. mehr Punkte
2. **weniger abgegebene Tipps** (gleiche Punkte mit weniger Tipps ist besser)
3. mehr Punkte aus dem Spieltagsbonus
4. mehr Punkte aus Bonusfragen
5. mehr Ergebnistipps
6. mehr Differenztipps
7. mehr Tendenztipps

Differenztipps zählen nur im Klassikmodus als eigene Trefferart, in allen anderen Berechnungsarten
zählen sie als Tendenztipps (so hat es das Altsystem gewertet).

Ein gemeinsamer Platz entsteht nur, wenn **alle** Kriterien gleich sind (dann nächster Platz entsprechend
übersprungen). Das gilt für Spieltags-, Saison- und ewige Rangliste.

- [x] Test: Reihenfolge und Plätze der gespeicherten Altranglisten werden reproduziert (mit P1.6/P1.7)

## 5a. Bonusfragen — Punkte nach Abgabezeitpunkt

Für die erreichbare Punktzahl ist der **Abgabezeitpunkt** maßgebend. Wer früh tippt und den
Tipp nicht ändert, bekommt mehr Punkte. Das ist gewollt.

### Mechanik

Je Frage gibt es mehrere Punktstaffeln mit einem Stichtag. Gewertet wird die **erste Staffel,
deren Stichtag nach dem Abgabezeitpunkt des Tipps liegt**. Beispiel:

| Stichtag | Punkte je richtigem Tipp |
|---|---|
| 07.08.2009 | 60 |
| 16.10.2009 | 30 |
| 15.01.2010 | 15 |

Ein Tipp vom 01.08.2009 bekommt 60 Punkte, einer vom 01.09.2009 noch 30, einer vom 01.11.2009
noch 15. **Nach dem letzten Stichtag gibt es 0 Punkte.** Dieser Fall wird ausdrücklich
behandelt und darf nicht als „Punkte unbekannt" durchrutschen.

### Änderung kostet die Staffel

Eine **Änderung der Antwort** setzt den Abgabezeitpunkt auf den Zeitpunkt der Änderung und
kann den Tipp in eine schlechtere Staffel rutschen lassen. Das ist beabsichtigt.

Umgekehrt: Der Zeitstempel wird **nur gesetzt, wenn sich die Antwort inhaltlich ändert.** Ein
Speichern ohne inhaltliche Änderung (Formular erneut abgeschickt, anderes Feld der Seite
bearbeitet) darf die Staffel nicht verschlechtern. `BonusPrediction` führt daher den
Abgabezeitpunkt, nicht „zuletzt geändert".

### Anzeige

Beim Tippen ist sichtbar, was der Tipp aktuell wert ist und ab wann weniger
(Badge an der Frage, zum Beispiel „15 Punkte je richtigem Tipp").

### Zeitpunkte wahlweise als Spieltag

Stichtage der Staffeln und das Ende der Frage lassen sich **entweder als Datum oder als Spieltag**
angeben. Bei den Stichtagen der Staffeln steht ein Spieltag für den Tippschluss seines ersten Spiels (erster Anstoß
abzüglich Vorlauf der Saison), beim **Ende der Frage** für das Ende seines letzten Spiels (letzter Anstoß plus
2 Stunden Spieldauer). Beides wird aus dem Spielplan berechnet, verschobene Spiele wirken also mit. Die Endwerte des
Altbestands liegen in der Regel 1,5 bis 5 Stunden nach dem letzten Anstoß eines Spieltags und werden bei der
Migration als Spieltag übernommen. Beim Kopieren aus dem Vorjahr bleiben Spieltage erhalten, feste Daten wandern um ein Jahr.

### Tippschluss, Sichtbarkeit, Verrechnung

- **Ende der Frage** ist der Tippschluss. Danach sind neue Tipps und Änderungen für diese Frage unmöglich.
  Schon **nach dem letzten Stichtag der Staffeln** ist die Eingabe gesperrt (ein neuer Tipp brächte 0 Punkte);
  die Frage bleibt bis zu ihrem Ende ohne Antworten der anderen sichtbar. Je Antwort zeigt die Seite Abgabezeit und
  Wert, an der Frage den Wert eines neuen oder geänderten Tipps samt Stichtag.
- **Wirksam ab Spieltag:** Ab diesem Spieltag zählen die Punkte der Frage in Saison- und Bonus-Rangliste.
  Der Wert ist im Backend jederzeit änderbar (zum Beispiel bei „erste Trainerentlassung").
- **Sichtbarkeit:** In der Bonus-Rangliste sieht man die Antworten der anderen je Frage erst mit dem
  **Ende der Frage** (wie im Altsystem); die eigene Antwort immer. „Wirksam ab Spieltag" steuert nur die Wertung; bei
  verschobenen Fragen (zum Beispiel „erste Trainerentlassung") werden Ende und Spieltag gemeinsam angepasst.
- **Mehrere Antworten:** jede Antwort wird einzeln gewertet; mehrere richtige Lösungen je Frage möglich.
- **Lösung offen:** Bis die Lösung eingetragen ist, gibt es keine Punkte.

### Kopieren und Spielerfragen

- Backend-Aktion an der Saison: Bonusfragen mit Staffeln aus einer anderen Saison kopieren (ohne Lösungen und Tipps).
- **Spielerfragen** (Torschützenkönig) sind ein Namensfeld mit Vorschlägen aus früheren Torschützen, freie Eingabe erlaubt.
  Ausgewertet wird über die Torschützenliste der Datenquelle; nicht eindeutig zuordenbare Namen ordnet der Admin im
  Backend zu. Es gibt keine Kaderpflege.

### Abnahmekriterien

- [x] Tipp vor dem ersten Stichtag → höchste Staffel; zwischen zwei Stichtagen → die spätere;
      nach dem letzten Stichtag → 0 Punkte
- [x] Frage ohne jede Punktstaffel → 0 Punkte, keine Exception
- [x] Änderung der Antwort setzt den Zeitstempel neu, Speichern ohne Änderung nicht
- [ ] Der Regressionsdatensatz (8) enthält mindestens eine Bonusfrage mit mehreren Staffeln
      und Tipps aus verschiedenen Staffeln

---

## 5b. Vereinstrends auf der Tippseite

Neben jedem Verein steht ein kurzer Trendtext („3 Niederlagen in Folge",
„seit 6 Spielen ohne Sieg", „erster Sieg nach 5 Spielen").

### Datengrundlage

Alle Spiele des Vereins **bis einschließlich des Spieltags vor dem getippten**, gleiche Liga
und Saison, nur mit Endergebnis, aufsteigend nach Spieltag. Daraus entsteht eine Folge aus
S/U/N (Sieg/Unentschieden/Niederlage, aus Sicht des Vereins, Heim und Gast korrekt gedreht).

Fortlaufend gezählt werden: aktuelle Serie an Siegen, Unentschieden, Niederlagen, Spiele ohne
Sieg, Spiele ohne Niederlage — und jeweils der Wert *unmittelbar vor* der laufenden Serie. Diese
„Vorher"-Werte machen Texte wie „erster Sieg nach 5 Spielen" möglich.

### Aktualitätsregel

Ein Trend erscheint **nur, wenn der Verein am letzten berücksichtigten Spieltag gespielt hat.**
Sonst stünde bei einem verlegten Spiel eine veraltete Serie.

### Schwellen (konfigurierbar, Standardwerte)

| Trend | Schwelle |
|---|---|
| Siege in Folge | ab 3 |
| Unentschieden in Folge | ab 4 |
| Niederlagen in Folge | ab 3 |
| Spiele ohne Sieg | ab 4 |
| Spiele ohne Niederlage | ab 4 |
| erster Sieg nach X Spielen ohne Sieg | X ab 3 |
| erste Niederlage nach X Spielen ohne Niederlage | X ab 3 |
| erster Punktgewinn nach X Niederlagen in Folge | X ab 4 |
| erster Punktverlust nach X Siegen in Folge | X ab 4 |

Zusätzlich: Trends ein/aus, frühester Spieltag, ab dem Trends erscheinen (Standard 1).

### Ein Trend je Verein

Die Regeln unten bilden vier Kategorien; **angezeigt wird je Verein höchstens ein Trend** — der erste
zutreffende in dieser Rangfolge (das Seltene, das den bisherigen Verlauf umwirft, zuerst):

1. **Erstes Saisonereignis** — erster Saisonsieg, erstes Unentschieden, erste Saisonniederlage
   (erst nach so vielen Spielen ohne dieses Ergebnis, wie die Schwelle der Trendwende verlangt)
2. **Trendwende** — erster Sieg / erste Niederlage / erster Punktgewinn / erster Punktverlust nach X Spielen
3. **Laufende Serie** — Siege / Unentschieden / Niederlagen in Folge (in dieser Reihenfolge, das
   erste Zutreffende gewinnt)
4. **Ohne Sieg / ohne Niederlage**

Damit entfallen Doppelaussagen von selbst („3 Niederlagen in Folge" statt zusätzlich „seit 3 Spielen ohne Sieg").

### Abnahmekriterien

- [x] Serienlogik als frameworkfreie Funktion über einer Liste von S/U/N, ohne Datenbank testbar
- [x] Je Kategorie ein Test, dazu: Verein hat am letzten Spieltag nicht gespielt → kein Trend;
      mehrere zutreffende Trends → genau *ein* Text nach der Rangfolge
- [x] Ein Verein ohne nennenswerten Trend zeigt nichts — keine leeren Platzhalter
- [x] Keine Datenbankabfrage je Verein in einer Schleife: ein Durchlauf über alle Spiele der
      Saison genügt für alle Vereine

---

## 5c. Mailversand

Versand über das **Notification Center** (`terminal42/notification_center`) als Pflichtabhängigkeit.
Die Erweiterung registriert eigene Benachrichtigungstypen (Admin-Mail, Tipperinnerung,
Ranglisten-Mail, Tippbestätigung) mit Platzhaltern (Tokens); Mailtexte, Betreff und Gateway pflegt
der Admin im Notification Center, die Erweiterung liefert Standardtexte (de/en) mit.

**Begriffe**

- *Teilnahme an einer Saison:* Ein Tipper nimmt teil, solange sein Konto nicht deaktiviert ist
  (auch während der Saison deaktivierbar, etwa wenn er den Einsatz nicht zahlt). Für Einsätze
  und Pott zählt zusätzlich, wer schon bezahlt hat, auch wenn er später deaktiviert wurde.
- *Aktiver Tipper:* Wer vom Admin freigeschaltet wurde: Konto nicht deaktiviert, nicht „wartet auf Freischaltung" und mit E-Mail-Adresse. Neue Tipper ohne bisherigen Tipp sind damit aktiv und bekommen die Erinnerung. Die Teilnahme an einer Saison (Tipps in Vorsaison/laufender Saison) spielt für die Mails keine Rolle.
- *Alle Tipper:* alle nicht deaktivierten Mitglieder mit Tipper-Rolle.

### a) Mail des Admins an Tipper

- [x] Backend-Funktion: Betreff und Text erfassen, Empfängerkreis wählen
      (**alle aktiven Tipper** oder **alle Tipper in der Datenbank**)
- [x] Vorschau mit Empfängerzahl vor dem Versand (Rückfrage an der Schaltfläche „Versenden“); Versand erst nach Bestätigung; Rundmails sind Datensätze unter Tippspiel > Rundmails, ein Datensatz wird nur einmal versendet
- [x] Je Empfänger eine eigene Mail (keine offene Verteilerliste); Anrede per Platzhalter
- [x] Versand über die Warteschlange (Contao-Messenger), ein fehlerhafter Empfänger bricht den Lauf nicht ab
- [x] Protokoll: wann, von wem, an wie viele, Fehler je Empfänger
- [x] Mitglieder ohne E-Mail-Adresse oder mit deaktiviertem Konto werden übersprungen und protokolliert

### b) Tipperinnerung

- [x] Nur **aktive Tipper** erhalten die Erinnerung, und nur, wenn sie für den bevorstehenden
      Spieltag noch nicht vollständig getippt haben
- [x] Jeder Tipper kann im Profil festlegen, ob er die Erinnerung **per Mail** erhält
      (Standard: ja)
- [x] Der Versandzeitpunkt ist **zentral konfigurierbar** als Vorlauf vor dem ersten Anstoß des
      Spieltags (Standard: 24 Stunden); mehrere Zeitpunkte sind möglich (zum Beispiel 24 h und 2 h)
- [x] Inhalt: Spieltag, Tippschluss, Zahl der offenen Spiele, alle Spiele des Spieltags mit den schon abgegebenen Tipps (auch für Tipper, die im Voraus tippen), Link zur Tippseite
- [x] Idempotent: je Tipper, Spieltag und Zeitpunkt höchstens eine Mail, auch bei mehrfach
      laufendem Cron
- [x] Verlegte Spiele: Maßgeblich ist der aktuell früheste noch offene Anstoß des Spieltags

### c) Ranglisten-Mail nach Spieltagsende

- [x] Auslöser: alle Spiele des Spieltags sind `Finished`
- [x] Jeder Tipper kann festlegen, ob er die Ranglisten-Mail erhält (Standard: ja);
      Empfänger sind aktive Tipper mit dieser Einstellung
- [x] Der Versandzeitpunkt ist **zentral** wählbar (nicht je Tipper): sofort nach Spieltagsende
      oder zu einer festen Uhrzeit des Folgetags (Standard: Folgetag 08:00)
- [x] Inhalt: Spieltagsplatz und -punkte des Empfängers, Spieltagsrangliste (obere Plätze),
      Saisonrangliste mit Veränderung zum Vorspieltag, Link zur Rangliste (Anzahl Plätze: Einstellung, Standard 10)
- [x] Idempotent: je Tipper und Spieltag genau eine Mail; ein später korrigiertes Ergebnis
      löst keine zweite Mail aus
- [x] Unvollständige Spieltage (verlegte Spiele) lösen **keine** Mail aus, bis alle Spiele
      beendet sind; Admin kann den Versand manuell anstoßen (Schaltfläche an der Saison, für den letzten gewerteten Spieltag)

### d) Tippbestätigung

- [x] Nach jeder Tippabgabe (neu, geändert oder zurückgenommen) geht eine Mail an den Tipper
      mit allen Tipps des Spieltags und dem Zeitpunkt der Bestätigung (einmal für die ganze Mail)
- [x] Ohne eingestellte Benachrichtigung (Einstellungen > Tippspiel) wird nichts versendet; ein
      Fehler beim Versand verhindert das Speichern der Tipps nicht
- [ ] Browserprüfung der Bestätigung mit einer echten Tippabgabe

### Gemeinsame Abnahmekriterien

- [x] Abmeldung je Mailart im Mitgliederprofil, wirksam für den nächsten Lauf
- [x] Kein Versand an Mitglieder, die die jeweilige Mailart abgewählt haben (Test)
- [ ] Versandlogik (wer bekommt wann was) frameworkfrei und ohne Datenbank testbar
- [x] Pflichttests für „aktiver Tipper": freigeschaltet mit offenen Tipps → bekommt Mail (auch ohne bisherigen Tipp); deaktiviert oder wartend → nie
- [x] Mailversand lässt sich im Entwicklungsbetrieb ohne Zustellung prüfen (Mail-Catcher)

---

## 5d. Kontakt zum Betreiber

Tipper müssen den Betreiber erreichen können. Das ist **Contao-Standard und nicht Teil des Bundles**:

- [x] Kontaktformular der Installation über den Contao-Formulargenerator, eingebunden auf einer
      eigenen Seite „Kontakt" und in der Navigation für angemeldete Mitglieder
- [x] Angemeldete Mitglieder: Name und E-Mail-Adresse sind vorbelegt; Spamschutz über das Bundle `fischerdigital/contao-form-delay-protection-bundle` der Installation (Mindestzeit 5 s, stilles Verwerfen unter 3 s)
- [x] Zustellung per Mail an den Betreiber (bei vorhandenem Notification Center als dessen
      Benachrichtigung, sonst über die Formularoption „E-Mail versenden")
- [x] Die Erweiterung liefert dafür keinen eigenen Code (außer der Standard-Benachrichtigung im Setup-Befehl); das Pflichtenheft hält nur fest,
      dass die Installation es bereitstellt

Ein internes Nachrichtensystem (Postfach, Threads, Ungelesen-Zähler) ist bewusst nicht vorgesehen;
der Aufwand steht in keinem Verhältnis zum Nutzen. Falls es später gewünscht ist, ist es ein
eigener Phase-3-Punkt.

---

## 5e. Registrierung mit Freischaltung

Neue Tipper registrieren sich selbst, werden aber erst nach Freischaltung durch einen Admin im
Backend zugelassen. Formular und Mitgliederverwaltung sind Contao-Standard; die Erweiterung
liefert die Freischalt-Regel.

- [x] Öffentliche Seite „Registrieren" in der Installation (Contao-Registrierungsmodul), mit
      Spamschutz; öffentlich bleiben damit nur Anmelden, Registrieren, Impressum, Datenschutz
- [x] Neue Konten sind **deaktiviert** und können sich nicht anmelden, bis ein Admin sie im
      Backend aktiviert
- [x] Der Admin wird bei jeder Registrierung benachrichtigt (Notification Center)
- [x] Backend-Filter „wartet auf Freischaltung" in der Mitgliederliste; Freischalten ist ein
      Klick (Konto aktivieren, Gruppe „Tipper" zuweisen)
- [x] Der neue Tipper erhält bei der Freischaltung eine Mail; bei Ablehnung wird das Konto
      gelöscht, ohne dass Tipps oder Ranglisten betroffen sind
- [x] Nicht freigeschaltete Konten zählen nicht als „aktive Tipper" (5c) und tauchen in keiner
      Rangliste auf
- [ ] Test: registriertes Konto kann sich nicht anmelden; nach Freischaltung kann es

---

## 6. Konfigurierbarkeit

Grundsatz: **konfigurierbar ist, was sich je Liga oder Tippgruppe sinnvoll unterscheidet oder
im Laufe der Zeit ändert; fest verdrahtet ist alles, was Darstellung oder Mechanik betrifft.**
Konfiguration gilt je Saison (Regelwerk der Saison), sofern nicht „global" vermerkt. Eine
abgeschlossene Saison behält ihr Regelwerk.

Ergebnis der Abstimmung:

| Option | Standard | Ebene | Begründung |
|---|---|---|---|
| Berechnungsart (`classic`, `classic_without_difference`, `goal_difference`, `goal_deviation`) | `classic` | Saison | Kern des Regelwerks; unterscheidet sich je Gruppe. Alle vier Arten werden angeboten; `classic` ist der Standard, weil ihn die meisten Gruppen verwenden |
| Höchstpunkte | 10 | Saison | Basis der Abweichungsformel |
| Abzug je Tor Abweichung | 1 | Saison | steuert die Spreizung zwischen guten und schlechten Tipps |
| Mindestpunkte bei richtiger Tendenz | 1 | Saison | verhindert, dass richtige Tendenz mit 0 Punkten endet |
| Zuschlag für exakten Tipp | 2 | Saison | belohnt den Volltreffer |
| Punkte Ergebnis / Differenz / Tendenz (Klassikmodi) | 4 / 3 / 2 | Saison | nur für die Klassikmodi relevant |
| Spieltagsbonus: Punkte | 10 | Saison | Gruppenspezifisch |
| Spieltagsbonus: aktiv | ja | Saison | schaltet den Bonus je Saison ab; die übrigen Bonusfelder erscheinen nur bei „aktiv“ |
| Spieltagsbonus: benötigte Treffer (mindestens 1) | 9 | Saison | hängt von der Spielzahl je Spieltag ab |
| Spieltagsbonus: Mindestgenauigkeit | Tendenz | Saison | legt fest, was als Treffer zählt |
| Ligatabelle: Punkte je Sieg / Unentschieden | 3 / 1 | Saison | historisch unterschiedliche Regeln, andere Ligen |
| Liga-Kennung der Datenquelle, Start- und Endjahr | — | Saison | bestimmt, woher Spiele kommen |
| Anzahl Spieltage, Spiele je Spieltag | 34 / 9 | Saison | hängt von der Liga ab (zum Beispiel 38 / 10) |
| Tippschluss: Vorlauf vor Anstoß in Minuten | 5 | Saison | Die Betriebsarten „nie sperren" und „immer sperren" entfallen; Schluss ist immer vor Anstoß |
| Begrenzung gleicher Tippergebnisse je Spieltag (Liste Ergebnis → Höchstanzahl) | leer | Saison | verhindert Dauertipp auf wenige Ergebnisse; leer heißt unbegrenzt |
| Anzeige des vergangenen Spieltags bis N Tage vor dem nächsten | 1 | global | Komfort in der Tippübersicht |
| Vereinstrends: ein/aus, frühester Spieltag, neun Schwellen (5b) | siehe 5b | Saison | stark Geschmackssache, in Ligen mit anderer Spielzahl nötig |
| Saisonstatistik je Verein: Mindestlängen für Serien (Siege, Niederlagen, ohne Niederlage, ohne Sieg), „nur torreichste Ergebnisse" | 3 / 3 / 4 / 4, ein | Saison | Phase 3 |
| Ranglisten: Mitglieder ohne Punkte ausblenden | nein | global | Komfort bei Karteileichen |
| Ranglisten: Saisonsieger-Sterne anzeigen | ja | global | Komfort |
| Ranglisten: Einträge je Seite | 25 | global | Komfort |
| Bestätigungsmail nach Tippabgabe (durch Mitglied / durch Admin für Mitglied) | an / an | global | Komfort, je Fall abschaltbar |
| Tipperinnerung: Vorlauf(e) vor erstem Anstoß des Spieltags | 24 h | global | Zeitpunkt ist zentral festgelegt, nicht je Tipper |
| Ranglisten-Mail: Versandzeitpunkt (sofort / Uhrzeit am Folgetag) | Folgetag 08:00 | global | zentrale Wahl, nicht je Tipper |
| Ranglisten-Mail: Anzahl angezeigter Plätze | 10 | global | begrenzt die Mailgröße |
| Mailart abonniert: Tipperinnerung, Ranglisten-Mail | ja / ja | je Tipper | Wahl des Empfängers; Zeitpunkt bleibt zentral |
| Einsatz, Gewinnränge, Prozentsätze, Sonderpreise | siehe 4.3 | Saison | echte Daten, nicht Konfiguration |

**Fest verdrahtet** (bewusst nicht konfigurierbar):

| Festlegung | Begründung |
|---|---|
| Niederlage in der Ligatabelle = 0 Punkte | gibt es in keiner relevanten Liga anders |
| Sortierung der Ligatabelle: Punkte, Tordifferenz, erzielte Tore | Regelwerk der Liga, kein Spielraum |
| Farben, Schriftgrößen und Abstufungen der Rangliste | gehören ins Theme (Design-Tokens), nicht ins Regelwerk |
| Maximal erreichbare Punkte je Spieltag | abgeleitet aus Regelwerk und Spielzahl, nie von Hand pflegen |
| Anzeige „0 Punkte" als Strich | Darstellung, per Template anpassbar |
| Hin-/Rückrunde-Auswertung, Zeitraumvergleiche | immer verfügbar, kein Schalter nötig |
| Tipps anderer erst nach Tippschluss sichtbar; eigene immer | Fairness; ein Schalter öffnet nur Betrug |
| Nachträgliche Tippänderung nach Anstoß unmöglich, auch für Admins | Nachvollziehbarkeit; Korrekturen laufen über `PointsAdjustment` |

---

## 7. Funktionsmodule

Reihenfolge = Abarbeitungsreihenfolge.

### Phase 1 — spielbar

- [x] **P1.1 Datenmodell + Backend** — Entitäten, Migrationen, DCAs für Saison, Verein, Spiel,
      Regelwerk; Spiele von Hand anlegbar und korrigierbar
- [x] **P1.2 Punkteengine** — `Scoring/` mit Unit-Tests aus 5
- [x] **P1.3 Datenimport** (siehe 8.2; als reproduzierbares Skript in `setup/import-lokal/` umgesetzt, nicht als Symfony-Command; Passwort-Start gehört zu P2.3) — früh, damit ab hier mit echten Daten entwickelt wird;
      setzt den Spielplan-Import aus P1.9 voraus (Vereine und Spiele kommen aus der Datenquelle)
- [x] **P1.4 Regressionstest** (8.1) — Stufe 1 (Referenzergebnisse) Abweichung 0 über 17 Saisons; Stufe 2 (Quellergebnisse) nur dort abweichend, wo sich Ergebnisse unterscheiden; Ranglistenplätze folgen mit P1.6/P1.7; Bonusfragen mit 5a
- [x] **P1.5 Tippabgabe** — Inhaltselement, an `tl_member` gebunden; Abgabeschluss serverseitig
      erzwungen (Anstoß abzüglich Vorlauf)
- [x] **P1.6 Spieltagsrangliste** — Punkte je Spiel, Summe, Platz; fremde Tipps erst nach Tippschluss (Plätze gegen alle Altranglisten geprüft, Abweichung 0; Mitglieder ohne gewerteten Tipp stehen ohne Platz am Ende)
      als **Tippübersicht-Matrix** (Tipper × Spiele): je Zelle Tipp und Punkte, Summenspalte, Platz.
      Fremde Tipps erst nach Tippschluss, eigene immer. Die **eigene Zeile** ist hervorgehoben,
      **exakte Ergebnistipps** ebenfalls. Punkte gelten zum aktuellen Spielstand, bei laufenden
      Spielen als vorläufig gekennzeichnet (Live-Berechnung gemeinsam mit P1.7)
- [x] **P1.7 Saisonrangliste** — laufende Tabelle, vorläufiger Live-Stand getrennt ausgewiesen. Spalten Platz mit Vorplatz und Trend, Tipps, E (exakt), T (Tendenz inkl. Differenz), X (Spieltagsbonus), B (Bonusfragen, mit P2.2), Punkte, + (Punkte des letzten Spieltags); Stichtag je Spieltag wählbar; Summenzeile und Legende. Plätze gegen alle Altranglisten geprüft (das Altsystem blendet einzelne Mitglieder in einzelnen Saisons aus, davon ausgenommen). Hinrunde/Rückrunde, Bonus-Rangliste und ewige Rangliste folgen (P3.1, P3.2, P2.2); Meistersterne mit P1.13
- [x] **P1.8 Spielplan + Ligatabelle** — Spieltagsnavigation, Tabelle aus Ergebnissen berechnet, (Tabelle gegen die Altsystem-Tabellen aller 12 Spieltage der Saison 2026/27 geprüft, Abweichung 0)
      Korrekturen berücksichtigt
- [x] **P1.9 Datenquelle: Spielplan-Import und Ergebnisabgleich** — Client (9), Symfony-Command,
      Contao-Cron; wird **vor P1.3** gebaut. Spiele werden nie von Hand angelegt (siehe 9)
- [x] **P1.15 Seitenstruktur und Navigation** (vor P1.10) — Der Seitenbaum der Installation ist flach (25 Seiten auf einer Ebene). Vereinbarter Zielbaum (Ordner-URLs, Gruppenseiten als Weiterleitung auf die erste Unterseite, Seiten-IDs bleiben, damit Einstellungen und Mail-Links halten):
      Hauptnavigation (zwei Ebenen): **Start**; **Tippen** (Tippabgabe, Tippübersicht [Spieltagsansicht mit den Tipps aller], Bonusfragen [nur die Abgabe]); **Ranglisten** (Saison, Bonus [Antworten und Punkte je Tipper], Ewige Rangliste, Spieltagssieger, Siegerliste); **Liga** (Tabelle, Spielplan [Seite neu, Element gibt es]); **Tippspiel** (Tipper, Spielregeln, Einsätze und Gewinne).
      Außerhalb der Hauptnavigation: **Mein Konto** (Profil, Profil bearbeiten, Abmelden) als eigene Kontonavigation im Kopf des Layouts (Platzierung in P1.10); Fußnavigation: Impressum, Datenschutz, Kontakt; versteckt und öffentlich: Anmelden, Registrieren, Registrierung gesendet, Passwort vergessen, Passwort gespeichert.
      Umgesetzt in der Dev-Installation mit dem Skript `setup/seitenbaum.sql` (nur Dev-IDs; für den Livegang in P4.1 zu übertragen): Gruppenseiten, Spielplan als eigene Seite, Ordner-URLs, Hauptnavigation zweistufig, Kontonavigation neu (im Kopf des Layouts, Platz bis P1.10), kein Menüeintrag für Anmelden-Seiten. Routen geprüft, die angemeldete Ansicht der Navigation nicht (kein Frontend-Login möglich). Zugriff verweigert leitet auf die Anmeldung weiter (Fehlerseite 401, Rücksprung zur gewünschten Seite über den Redirect-Parameter von Contao; Login-Modul „zur letzten Seite“), die Startseite hat den Alias `index` (Adresse ohne /start). Kontakt bleibt bewusst nur für Mitglieder, Gäste nutzen die Angaben im Impressum
- [ ] **P1.17 Inhalt der Fehlerseiten und Startseite** — Startseite umgesetzt (Dev, `setup/startseite.sql`): Hero mit Begrüßung, neues Modul **Spieltag-Status** (`tippspiel_status`: aktueller Spieltag, nächster Tippschluss, wie viele Spiele noch nicht getippt sind, Button zur Tippabgabe), neues Modul **Rangliste (kompakt)** (`tippspiel_top_ranking`: erste N Plätze, eigene Zeile hervorgehoben bzw. angehängt), Spieltagssieger, Schnellzugriffe. Einsatz-Hinweis als Band über dem Inhalt (Dev, `setup/einsatzhinweis.sql`). Offen: Text der 404-Seite, Links (Start, Anmeldung); Handyansicht und Dunkelmodus der Startseite nicht geprüft
- [x] **P1.16 Vereinslogos und Vereinskürzel** — Neue Felder am Verein: „Kürzel“ (bis 8 Zeichen) und „Logo-Datei“. `ClubMasterData` läuft nach jedem Import (Cron, Befehl, Backend): füllt leere Kürzel aus einer Liste der gängigen Vereine (von Hand gepflegte bleiben) und lädt Logos aus der Logo-Adresse in `files/tippspiel/logos` (Typ- und Größenprüfung, SVG mit Skript wird abgelehnt; Ordner mit `.public`, Auslieferung über `public/files` nach `contao:symlinks` — beim Livegang nach dem ersten Abgleich ausführen). Anzeige: Logo in Tabelle, Spielplan, Tippabgabe; Tippübersicht mit Logo und Kürzel (Kurzname, wenn keins gepflegt) in den Spaltenköpfen. Nicht geprüft: Aussehen im angemeldeten Zustand; Größe und Platz der Logos gehören zu P1.10
- [x] **P2.7 Pflichtseiten der Installation** — Seite „Passwort vergessen" (Modul mit Benachrichtigung des Notification Centers, nur E-Mail-Adresse, Sicherheitsfrage; Link „Passwort vergessen?" auf der Anmeldeseite; nach dem Setzen Weiterleitung auf „Passwort gespeichert"), Kontaktformular (Seite Kontakt; Name und E-Mail für Angemeldete vorbelegt, Zustellung per Notification Center mit Antwortadresse, Zeitsperre gegen Spam), Captcha der Registrierung geprüft. Alles nur in der Dev-Datenbank (P4.1). Offen: Contao-Standardtexte siezen („Bitte beantworten Sie…") — Teil von P1.10; Ablauf nach dem Setzen eines neuen Passworts nicht durchgespielt
- [x] **P1.10 Templates + Design-Umsetzung** (10) — Umgesetzt in der Installation (`theme/`, nicht im Bundle): Hauptnavigation als Gruppenleiste mit Unterleiste der aktiven Gruppe (Handy: untere Leiste mit Symbolen, Unterseiten darüber), Kontonavigation klein im Kopf, Hell/Dunkel-Umschalter behoben (explizit dunkel hatte keine Farben), goldene und silberne Meistersterne, Einsatz-Hinweis als Band im Kopf (nicht sichtbar geprüft, da das Testmitglied nichts offen hat), Spieltagssieger als Karte, Tabellen, Stichtagsauswahl, Tippabgabe (Tore nebeneinander), Logos und Kürzel. Contao-Meldungen für Tipper auf „du“ (`contao/languages/de/default.php` der Installation; Backend und Mailtexte des Notification Centers unverändert). Geprüft per Screenshot in Hell/Dunkel (Dunkel nur Tippübersicht) und auf 390 px Breite (Saison, Tippübersicht, Tippabgabe). Nicht geprüft: Registrierungs- und Passwortseiten angemeldet/abgemeldet nach dem Umbau, Einsatz-Hinweis, Logos in Tabelle und Spielplan. Offen: Start zeigt noch „Inhalt folgt“, Texte der Fehlerseiten (P1.17)
- [x] **P1.11 Vereinstrends auf der Tippseite** (5b; erstes Saisonereignis erst nach so vielen Spielen ohne dieses Ergebnis wie die Trendwende-Schwelle, sonst stünde nach Spieltag 1 bei allen „erster Saisonsieg"; Schwellen je Saison im Backend) — braucht nur Spiele mit Ergebnis;
      zurückstellbar, falls Phase 1 zu groß wird
- [x] **P1.12 Manuelle Ergebniskorrektur** (9.1) — im Backend am Spiel, vor dem ersten Echtbetrieb. Umgesetzt als Abschnitt „Manuelle Korrektur" am Spiel (Haken, Grund, Vorwert, Benutzer, Zeitpunkt, abweichender Quellstand); Änderung von Ergebnis oder Status eines Quellspiels setzt die Korrektur automatisch, Haken entfernen hebt sie auf
- [x] **P1.13 Meistersterne** — Der Admin legt am Saisonende den oder die Meister fest (Backend an der
      Saison, Mitglieder mehrfach wählbar; Vorschlag aus der Abschlussrangliste nach 5.7, ein gemeinsamer
      Platz 1 ergibt mehrere Meister). Je gewonnener Saison ein Stern am Namen: **golden für die zuletzt
      abgeschlossene Saison, silbern für alle früheren**. Anzeige in der **ewigen Rangliste** und in der
      **Tipperübersicht** (P1.14). Altbestand (Meister vergangener Saisons) wird übernommen.
      Abgeschlossene Saisons werden nachträglich nicht neu bewertet (Altergebnisse gelten unverändert).
      Umgesetzt: Feld „Meister" an der Saison (Vorschlag aus der Rangliste, solange leer), `ChampionService`,
      Sterne in Spieltags- und Saisonrangliste; ewige Rangliste (P3.1) und Tipperübersicht (P1.14) nutzen den Service.
      Laufende (aktive) Saisons zählen nicht.
- [x] **P1.14 Tipperübersicht** — Liste aller Tipper mit Meistersternen (und weiteren Eckdaten wie
      Mitglied seit, Saisons, Titel); Umfang vereinbart: Name, Meistersterne, Mitglied seit, Anzahl teilgenommener Saisons (Saisons mit mindestens einem Tipp); nur Tipper mit Tipp in der gewählten Saison (gesperrte fehlen); alphabetisch; Klarnamen per Elementeinstellung zuschaltbar

### Phase 2 — Vollbetrieb

- [x] **P2.1 Einsätze und Gewinne** (4.3) — Saison: Gewinne aktiv, Einsatz, Verteilung (prozentual/fest, je Platz ein Eintrag unter der Saison; Beträge im Backend deutsch formatiert), Spieltags- und Höchstspieltagspreis (aus dem Pott vorab), Plausibilitätsprüfung. Mitglied: Checkbox „muss Einsatz zahlen" (Standard ja). Zahlung je Saison: unter der Saison stehen alle Zahlungspflichtigen, bezahlt wird per Symbol umgeschaltet (Datum = heute, änderbar; Notiz), keine Teilzahlungen; neue Saison = alle wieder offen. Inhaltselement „Einsätze und Gewinne" und Modul „Einsatz-Hinweis" (konfigurierbare Meldung, solange ein angemeldetes Mitglied offen ist; als Banner im Layout nutzbar). Nicht gebaut: Zahlstatus in der Mitgliederansicht
- [x] **P2.2 Bonusfragen** — Teilschritte: (a) Datenmodell + Backend, (b) Wertungskern, (c) Import Altbestand + Regression, (d) Tippabgabe, (e) Wertung in Saisonrangliste + Bonus-Rangliste, (f) Spielerfragen; Verwaltung, Tippabgabe im Zeitfenster, Punktstaffeln (5a),
      Auswertung, Rangliste. Erledigt: (a), (b), (c) mit Regression (277 von 279 Saisonsummen gleich; 2 bewusste Abweichungen durch Erfassungsfehler im Altbestand), Bonuspunkte in der Saisonrangliste (je Frage ab Verrechnungsspieltag), (d) Tippabgabe, Antworten der Mitspieler (sichtbar ab Ende der Frage) und Bonus-Rangliste als Inhaltselement, Backend-Aktion „Fragen der Vorsaison übernehmen“. (f) Spielerfragen: Namensvorschläge aus den Torschützen der letzten drei Saisons, Backend-Aktion „Torschützenkönig ermitteln“ in der Lösungsliste (alle Torschützen mit den meisten Toren, Eigentore zählen nicht, Elfmeter schon; abweichende Schreibweisen wie „Harry Kane“ zu „H. Kane“ werden über Nachname und Anfangsbuchstabe zugeordnet, übrige Namen meldet die Aktion zur manuellen Lösung)
- [ ] **P2.3 Mailversand** (5c) — Admin-Mail an Tipper, Tipperinnerung, Ranglisten-Mail nach Spieltagsende, Abo-Einstellungen im Profil. Erledigt: Versand über das **Notification Center** (Pflichtabhängigkeit, eigene Typen „Tippspiel: Tipperinnerung" und „Tippspiel: Rangliste" mit Platzhaltern), Befehl `cgoit:tippspiel:setup-mails` legt die Standard-Benachrichtigungen an (nur der Inhalt, HTML mit automatischem Text-Fallback; Kopf, Fuß und Gestaltung gehören ins Mail-Template der Installation `templates/mail_default.html.twig`, das Bundle liefert keins. Den Seitennamen liefert die Twig-Funktion `site_name()` (Startseite der Installation, auch ohne Seitenaufruf), die Fußlinks sind Einfügemarken auf Seiten-Aliase wie `{{link_url::impressum}}`, die beim Versand zu absoluten Links werden). **Einstellungen** unter System > Einstellungen > Tippspiel (saisonunabhängig): Benachrichtigungen, Vorlauf der Erinnerungen in Stunden (Standard eine Erinnerung 24 Stunden vorher, mehrere möglich), Ranglisten-Mail sofort oder Folgetag zur Uhrzeit, Seiten für die Links (Tippen, Rangliste). Aktiv ist, wer vom Admin freigeschaltet wurde (Konto nicht deaktiviert, nicht wartend); die Erinnerung geht an Aktive mit offenen Tipps und Abo, die Ranglisten-Mail an Aktive mit Wertung am zuletzt vollständig beendeten Spieltag. Cron alle 10 Minuten, Versandprotokoll `tl_tippspiel_mail_dispatch` (je Tipper, Mailart, Spieltag, Zeitpunkt eine Mail; Fehlschlag wird wiederholt). Der Versand läuft über die Contao-Warteschlange (Messenger-Worker nötig). Absolute Links brauchen die Domain an der Startseite (Feld „Domainname"). Auch die Mails der Registrierung laufen über das Notification Center: Bestätigungsmail (Typ „Mitglied: Registrierung" des Notification Centers, im Registrierungsmodul als Benachrichtigung zu wählen), Admin-Hinweis „Tippspiel: Neue Registrierung" und Mail „Konto freigeschaltet" an den Tipper (beide in den Einstellungen zu wählen); der Befehl legt alle Standardtexte an. Offen: Admin-Rundmail mit Vorschau (a), Tippbestätigung, Prüfung mit echtem Mailversand (bisher nur Mail-Catcher)
- [x] **P2.4 Mitspielerliste und Profil** — Die Mitspielerliste ist mit der Tipperübersicht (P1.14) erledigt. Profil: Das Element Mein Profil zeigt dem angemeldeten Tipper nur seine eigene Statistik der Saison (Platz, Punkte, Tipps, Treffer, Bonus, Spieltagssiege) und seine gespeicherten Daten; ein Link führt zur Bearbeitungsseite mit dem Contao-Modul Persönliche Daten (Name, E-Mail; das Passwort darf dort ab Contao 6 nicht mehr stehen) und darunter dem Modul Passwort ändern, dazu zwei Häkchen Tipperinnerung per Mail und Ranglisten-Mail (Standard ja; der Versand folgt mit P2.3). Statistiken anderer Tipper gibt es nicht. Bewusst nicht gebaut: Lieblingsverein. Offen: Speichern des Profils im Browser nicht durchgespielt
- [x] **P2.5 Spieltagssieger** — einschließlich höchster Spieltag der Saison. Sieger je vollständig beendetem Spieltag (bei völligem Gleichstand mehrere), Siege je Tipper, höchster Spieltagssieg der Saison (bei Gleichstand alle); in abgeschlossenen Saisons zählt ein Spieltag auch mit einem Spiel ohne Ergebnis. Gegen alle Altsaisons geprüft. Zusätzlich das kompakte **Frontend-Modul** „Spieltagssieger (kompakt)" für Startseite und Layout-Spalten (Sieger der zuletzt beendeten Spieltage, Anzahl im Modul einstellbar, 0 = alle); es ist das einzige Modul, alles andere sind Inhaltselemente. Die Geldbeträge folgen mit P2.1
- [x] **P2.6 Registrierung mit Freischaltung** (5e) — Contao-Registrierungsmodul mit Benutzername, Vor- und Nachname, E-Mail und Passwort. Ablauf: Der Tipper bestätigt zuerst seine E-Mail-Adresse über einen Link; erst danach bleibt das Konto deaktiviert als „Wartet auf Freischaltung" stehen (Filter in der Mitgliederliste) und der Admin bekommt eine Mail. Das Symbol Freischalten aktiviert das Konto, stellt die Gruppe sicher und schickt dem Tipper eine Mail; Ablehnen = Mitglied löschen, ohne Nachricht an den Tipper. Nicht bestätigte oder nicht freigeschaltete Konten sind deaktiviert und zählen damit nirgends. Spamschutz: das Registrierungsmodul bringt ein eigenes Captcha (Sicherheitsfrage) mit und ist damit geschützt. Mailtexte über das Notification Center (P2.3). Offen: Mailversand im Echtbetrieb noch nicht geprüft

### Abschluss — Livegang

- [ ] **P4.1 Livegang-Plan** (zuletzt, nach P1.10) — **Die Dev-Installation wird komplett auf den Server kopiert** (Datenbank und Dateien); Seiten, Artikel, Module, Layout, Theme, Benachrichtigungen und Texte kommen damit mit und werden **nicht** neu angelegt (die SQL-Skripte unter `setup/` der Installation sind nur Nachweis). Die Altdaten werden vorher **lokal, einmalig zu einem Stichtag** übernommen:
      1. Produktive Datenbank des Altsystems zum Stichtag in die lokale Altsystem-Kopie (ddev) einspielen.
      2. `setup/import-lokal/run.sh` lokal ausführen: lädt den Altbestand ins Staging-Schema `altbestand`, **entfernt zuerst alles Übernommene** aus der Installation (`reset.sql`: Tipps, Bonusfragen mit Staffeln, Lösungen und Antworten, Einsätze, Mail-Protokoll, Meister, Mitglieder des Altbestands), legt Saisons an, gleicht Spielpläne ab und übernimmt Mitglieder, Tipps, Bonusdaten und Einsätze erneut. Wiederholbar bis zum Stichtag der Übergabe.
      3. Probelauf mit Regressionsvergleich (P1.4) und Bericht des Imports prüfen; Mitglieder ohne Altbestand (Testmitglieder) entfernen.
      4. `DROP_ALTBESTAND=1 setup/import-lokal/run.sh` bzw. das Schema `altbestand` löschen, dann Datenbank (ohne Altdaten-Schema) und Dateien (`files/`, `public/`, Theme-Build) auf den Server kopieren.
      Auf dem Server nach dem Kopieren: `.env` und Einstellungen (Domain, Datenbank, Mail-Absender), Cache leeren, Messenger-Worker und Cron einrichten, SPF/DKIM, Testdaten der Entwicklung (Simulationen, Testtipps) vorher entfernt. Umschalten: Tippsperre bzw. Wartungsfenster zwischen letztem Altimport und Freigabe, Passwort-Start der Mitglieder (unbrauchbares Passwort, Zurücksetzen per Mail), Rückfallplan (Altsystem bleibt bis zur Freigabe unverändert erreichbar). Nicht geprüft: ob `import.sql` und das Reset bei neuen Mitgliedern im neuen System zwischen zwei Läufen alles Gewünschte behalten.

### Phase 3 — Historie

- [x] **P3.1 Ewige Rangliste** über alle Saisons der Liga einschließlich der laufenden (Saisons, Tipps, E, T, X, B, Punkte; Reihenfolge nach 5.7; Meistersterne). Summen gegen das Altsystem geprüft, Abweichungen nur durch die bekannten Altbestandsfälle (ausgeblendete Mitglieder, Absteiger-Frage 2015/16)
- [ ] **P3.2 Hinrunde/Rückrunde**, Zeitraumvergleiche — *zurückgestellt, zum Start nicht nötig*
- [ ] **P3.3 Statistiken** *(zurückgestellt, zum Start nicht nötig)* — Erfolgsquote je Verein, beste/schlechteste Spieltage, längste Serien
      über die Saison (nutzt `Trend/` im Saisonmodus)
- [ ] **P3.4 Direktvergleich** zweier Mitspieler — *zurückgestellt, zum Start nicht nötig*
- [x] **P3.5 Siegerliste** der abgeschlossenen Saisons — Platz 1 bis 3 je Saison, neueste zuerst (gleiche Plätze gemeinsam)

---

## 8. Datenübernahme und Qualitätssicherung

### 8.1 Regressionstest

Maßstab ist ein Datensatz mit bekannten Ergebnissen: Spiele, Tipps und die dafür
unabhängig ermittelten Punkte und Platzierungen. Er umfasst mehrere vollständige Saisons.

- [x] Fixture aus dem Datensatz erzeugen (Ergebnis, Tipp, erwartete Punkte)
- [x] Neue Engine über alle Saisons laufen lassen
- [x] **Abweichung = 0** als Testbedingung
- [x] Jede Abweichung einzeln klären und benennen (Fehler der Engine oder Fehler im Datensatz);
      nicht wegdiskutieren
- [ ] Der Datensatz enthält mindestens: einen Spieltag mit 8 und einen mit 9 Treffern (5.4),
      eine Bonusfrage mit mehreren Staffeln (5a), ein Remis mit abweichender Höhe (5.2)

Der Test ist die Rechtfertigung dafür, die Historie überhaupt zu übernehmen.

### 8.2 Einmaliger Datenimport aus dem Altbestand

Der bestehende Datenbestand (rund 82.500 Tipps, 49 Mitspieler, Historie über mehrere Saisons)
wird einmalig übernommen. Die Feldzuordnung zwischen Altbestand und Zielmodell ist ein lokales,
nicht eingechecktes Arbeitsdokument; dieses Pflichtenheft beschreibt nur die Anforderungen.

- [ ] Symfony-Command, idempotent, mit `--dry-run`
- [ ] Reihenfolge nach Abhängigkeiten: Saisons → Vereine → Zugehörigkeiten → Spieler (nur die für
      Bonusfragen referenzierten) → Spiele → Mitglieder → Tipps → Bonusfragen, -lösungen, -tipps,
      -staffeln → Saisonsieger und Korrekturen → Einsätze
- [ ] Abgeleitete Daten (vorberechnete Ranglisten) werden **nicht** übernommen
- [ ] Mitglieder werden als Contao-Mitglieder angelegt; **Kennwörter sind nicht übertragbar**,
      aktive Mitglieder setzen ein neues Kennwort
- [ ] Zeilenzahlen vor und nach der Übernahme je Tabelle protokolliert
- [ ] Jeder Tipp zeigt auf ein existierendes Spiel und ein existierendes Mitglied
- [ ] Bekannte Lücken (zum Beispiel ein Spiel ohne Ergebnis) werden protokolliert, nicht
      verschwiegen
- [ ] Ein zweiter Lauf ändert nichts

### 8.3 Laufende Qualitätssicherung

- [ ] `vendor/bin/phpunit` — `Scoring/`, `Ranking/` und `Trend/` mit echter Abdeckung
- [x] `phpstan` auf hoher Stufe, ohne Fehler
- [x] `ecs` ohne Fehler
- [ ] Keine Logik in Twig-Templates
- [x] CI-Matrix: unterstützte PHP- und Contao-Versionen

---

### 8.3 Passwort-Start der migrierten Mitglieder

Importierte Mitglieder haben ein unbrauchbares Passwort und setzen sich vor der ersten Anmeldung
selbst eines. Verfahren: Standard-Funktion „Passwort vergessen“ von Contao, keine eigenen
Einmal-Links und keine Übernahme alter Passwort-Hashes.

- [x] Login-Seite enthält das Modul „Passwort vergessen“ und einen Link darauf
- [x] Zurücksetzen funktioniert allein mit der E-Mail-Adresse (Modul ohne Benutzername), Link führt zum Formular für das neue Passwort; Sicherheitsfrage für Gäste
- [ ] Mailversand auf dem Live-System geprüft (Absender, SPF/DKIM), Probelauf mit eigener Adresse
- [ ] Rundmail am Starttag an alle aktiven Mitglieder: Hinweis auf den Umzug, Benutzername, Link zum
      Passwort-Setzen (Versand über 5c, bis dahin manuell)
- [ ] Abgelaufener Link: neuer Link jederzeit über die Login-Seite
- [ ] Gesperrte Altkonten bleiben gesperrt; auf Wunsch schaltet der Admin sie frei
- [ ] Test-Mitglied samt Testtipps vor dem Start löschen

## 9. Datenquelle

**OpenLigaDB** (`api.openligadb.de`): kostenlos, ohne Schlüssel. Genutzt werden:

- stabile Spiel-ID als Integer
- eigenes Feld „beendet" statt überladener Zahlencodes
- Ergebnisse mit Halbzeit **und** Endstand
- Tore mit Spielminute und Zwischenstand
- Vereine mit ID und Logo-URL

Beobachtungen am Datenbestand (Bundesliga 2024 bis 2026, geprüft Dezember 2026):

- Die Vereins-ID bleibt über Saisons hinweg gleich; `Club` ist daher saisonunabhängig,
  die Zuordnung zur Saison steht in `SeasonClub`.
- Halbzeit- und Endstand sind Ergebnisse vom Typ 1 bzw. 2; **die Typ-ID zählt, nicht der Name**
  (derselbe Typ heißt „Halbzeitergebnis" und „Halbzeit"). Ein angesetztes Spiel hat keine Ergebnisse.
- Das Feld „beendet" ist die Quelle für den Status `Finished`. Ein laufendes Spiel mit
  Teilergebnis wurde im Bestand nicht beobachtet; die Statusableitung (4.1) muss es trotzdem
  aus Anstoß und Ergebnis erkennen.
- Die Tor-Minute fehlt gelegentlich (2024: 37 von 942 Toren); Tore tragen Merkmale für Elfmeter,
  Eigentor und Nachspielzeit.
- Logos sind Adressen bei fremden Servern (Wikimedia, imgur, DFB) und sind nicht dauerhaft zugesichert.
- Anstoß liegt als Ortszeit und als UTC vor; gespeichert wird UTC.
- Für einen billigen Änderungstest je Spieltag gibt es eine Abfrage des letzten Änderungszeitpunkts.

### Spielplan-Import

Saison, Vereine, Vereinszugehörigkeit und Spielplan kommen aus der Datenquelle; im Backend wird
nur die Saison mit Liga-Kennung und Startjahr angelegt und der Import angestoßen.

- [x] Backend-Aktion an der Saison „Spielplan importieren" und gleichwertiger Symfony-Command
- [x] Legt Vereine an bzw. aktualisiert sie (Schlüssel: Vereins-ID der Quelle) und ordnet sie
      der Saison zu (`SeasonClub`), ohne dass Vereine von Hand zugeordnet werden
- [x] Legt alle Spiele der Saison an (Schlüssel: Spiel-ID der Quelle, je Saison) mit Spieltag und Anstoß
- [x] Verschobene Spiele und neu angesetzte Anstöße werden bei jedem Lauf übernommen
- [x] Idempotent, mit `--dry-run`; ein zweiter Lauf ändert nichts
- [x] Die Handanlage von Spielen im Backend bleibt für Ligen ohne Quelle möglich, ist aber nicht der Normalweg

**Abnahmekriterien**

- [x] Client hinter einem Interface, damit eine zweite Quelle nachrüstbar ist
- [x] Ein unbekanntes oder leeres Ergebnis führt **nie** zu ungültigem SQL oder zum Abbruch des
      Abgleichlaufs
- [x] Der Abgleich ist idempotent und schreibt nur bei echter Änderung
- [x] Ein Spiel, das die Quelle nicht kennt, wird übersprungen und protokolliert
- [x] Tore mit Spielminute werden gespeichert
- [x] Ein Spiel bleibt nicht „live", wenn die Quelle nichts Neues liefert (Statusableitung, 4.1)
- [x] Netzwerkfehler und Zeitüberschreitungen werden protokolliert und beim nächsten Lauf nachgeholt

### 9.1 Manuelle Ergebniskorrektur

Das Ergebnis eines Spiels muss im Backend manuell korrigierbar sein. Normalfall bleibt die
Korrektur bei der Datenquelle; die manuelle Korrektur deckt den Fall ab, dass dort nichts passiert.

- [x] Backend-Funktion am Spiel: Halbzeit- und Endstand sowie Status setzen, mit Pflichtfeld
      „Grund"; Berechtigung nur für Admins
- [x] Eine manuelle Korrektur wird als solche gekennzeichnet (Kennzeichen, Zeitpunkt, Benutzer,
      Grund, vorheriger Wert) und **vom Ergebnisabgleich nicht überschrieben**
- [x] Weicht die Datenquelle später von einem manuell korrigierten Ergebnis ab, wird das
      protokolliert und im Backend am Spiel angezeigt, aber nichts überschrieben
- [x] „Korrektur aufheben" stellt den Stand der Datenquelle beim nächsten Abgleich wieder her
- [x] Ranglisten, Tabellen und Trends verwenden sofort das korrigierte Ergebnis (gleiche
      Berechnung wie bei Quellergebnissen, kein Sonderpfad); bereits versandte Ranglisten-Mails
      werden nicht erneut verschickt (5c)
- [x] Tipps bleiben unverändert; nur die Punkte folgen dem korrigierten Ergebnis
- [x] Test: korrigiertes Ergebnis → Punkte neu; Abgleich danach ändert das Spiel nicht;
      nach Aufheben wird der Quellwert übernommen

---

## 10. Design und Barrierefreiheit

Verbindlich ist der Styleguide mit fünf Ansichten.

- [x] Design-Tokens als CSS-Custom-Properties, **Hell- und Dunkelmodus gleichwertig**
- [x] Zahlen in Tabellenziffern (`font-variant-numeric: tabular-nums`)
- [x] Farbe ist nie die einzige Information (zusätzlich Text, Symbol oder Form)
- [x] Nichts Bedienbares ist niedriger als 44 Pixel
- [x] Jede Ansicht ist ab 360 Pixel Breite nutzbar
- [x] Keine Logik in Twig-Templates
- [x] Akzentfarbe Blau; Orange bedeutet „läuft live"
- [x] Asset-Build mit `terminal42/contao-build-tools` und Webpack Encore, sobald Assets anfallen

---

## 11. Offene Entscheidungen

- [x] **Mehrere Ligen gleichzeitig?** Für eine öffentliche Erweiterung relevant, für die
      Tippgruppe nicht; Modell (`Season` mit Liga-Kennung) lässt es offen
- [x] **Umstellungszeitpunkt** — Saisonwechsel ist der einzige sinnvolle Schnitt
- [x] **Lieblingsverein** — Freitext oder Auswahl aus den Vereinen der Saison?
- [x] **Mailversand** — Standardwerte für Erinnerungs- und Ranglisten-Zeitpunkt bestätigen
