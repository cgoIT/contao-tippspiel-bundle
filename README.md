# Contao Tippspiel Bundle

[![](https://img.shields.io/packagist/v/cgoit/contao-tippspiel-bundle.svg)](https://packagist.org/packages/cgoit/contao-tippspiel-bundle)
![Dynamic JSON Badge](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FcgoIT%2Fcontao-tippspiel-bundle%2Fmain%2Fcomposer.json\&query=%24.require%5B%22contao%2Fcore-bundle%22%5D\&label=Contao%20Version)
[![](https://img.shields.io/packagist/dt/cgoit/contao-tippspiel-bundle.svg)](https://packagist.org/packages/cgoit/contao-tippspiel-bundle)
[![CI](https://github.com/cgoIT/contao-tippspiel-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/cgoIT/contao-tippspiel-bundle/actions/workflows/ci.yml)

## Inhaltsverzeichnis

- [Kurzüberblick](#kurzüberblick)
- [Funktionen](#funktionen)
- [Voraussetzungen](#voraussetzungen)
- [Installation](#installation)
- [Schnellstart](#schnellstart)
- [Handbücher](#handbücher)
- [Datenquellen](#datenquellen)
- [Mails](#mails)
- [Automatik](#automatik)
- [Styling](#styling)
- [Mitwirken](#mitwirken)
- [Lizenz](#lizenz)

## Kurzüberblick

Das **Contao Tippspiel Bundle** macht aus einer Contao-5-Installation ein Tippspiel für Fußball-Ligen. Mitglieder tippen Spielergebnisse und Bonusfragen, die Erweiterung berechnet Punkte, Ranglisten und die Ligatabelle. Benutzerverwaltung, Seiten und Inhalte übernimmt Contao selbst.

Spielplan und Ergebnisse kommen automatisch aus [OpenLigaDB](https://www.openligadb.de), Spielerkader optional aus Wikipedia. Der Betreiber pflegt nur noch Saison, Regeln, Bonusfragen und Mitglieder.

![Startseite](docs/images/start.jpg)

## Funktionen

- **Tippabgabe** je Spieltag, auch im Voraus, mit Vereinstrends („4 Niederlagen in Folge") und Tippbestätigung per Mail
- **Vier Berechnungsarten** (klassisch, klassisch ohne Differenz, Tordifferenz, Torabweichung), je Saison einstellbar, dazu ein **Spieltagsbonus**
- **Bonusfragen** (Meister, Absteiger, Torschützenkönig …) mit Punktestaffeln nach Abgabezeitpunkt
- **Ranglisten:** Saison, Bonus, Spieltagssieger, ewige Rangliste, Siegerliste; Meistersterne
- **Ligatabelle und Spielplan** aus den echten Ergebnissen, inklusive Formkurve
- **Einsätze und Gewinne** mit Pott und Verteilung nach Platz
- **Mails über das Notification Center:** Tipperinnerung, Ranglisten-Mail, Tippbestätigung, Rundmails mit Versandprotokoll
- **Registrierung mit Freischaltung** durch den Admin
- **Verwaltung** im Backend mit Karten-Übersicht, manueller Ergebniskorrektur und Berechtigungen je Bereich
- **Neutrales Standard-Styling**, hell und dunkel, mit CSS-Variablen anpassbar oder abschaltbar

![Tippabgabe](docs/images/tippabgabe.jpg)

## Voraussetzungen

- PHP 8.4 oder neuer
- Contao 5.7
- [Notification Center](https://github.com/terminal42/contao-notification_center) 2.7 oder neuer (wird mitinstalliert)
- ein funktionierender Contao-Cron

## Installation

```bash
composer require cgoit/contao-tippspiel-bundle
vendor/bin/contao-console contao:migrate
vendor/bin/contao-console cgoit:tippspiel:setup-mails
```

Der letzte Befehl legt die Standard-Benachrichtigungen im Notification Center an.

## Schnellstart

1. Unter **System › Einstellungen › Tippspiel** die angelegten Benachrichtigungen zuweisen.
2. Unter **Tippspiel › Verwaltung** eine **Saison anlegen** (Liga-Kennung zum Beispiel `bl1`, Startjahr) und **Spielplan abgleichen**.
3. Mitgliedergruppe „Tipper" anlegen, Seiten schützen und die Tippspiel-Inhaltselemente einbinden.
4. Bonusfragen anlegen und den Cron einrichten.

![Verwaltung](docs/images/admin-verwaltung.jpg)

Die ausführliche Anleitung steht im [Admin-Handbuch](docs/admin-handbuch.md).

## Handbücher

- [Benutzerhandbuch](docs/benutzerhandbuch.md): für Tipper, mit Screenshots aller Seiten
- [Admin-Handbuch](docs/admin-handbuch.md): alle Aufgaben im Backend, von der Einrichtung bis zum Saisonabschluss

## Datenquellen

- **Spielplan, Ergebnisse, Tore:** [OpenLigaDB](https://www.openligadb.de), kostenlos und ohne Schlüssel. Ein Ergebnis lässt sich im Backend manuell korrigieren; der Abgleich überschreibt die Korrektur nicht.
- **Spielerkader:** optional von Wikipedia (Lizenz [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/deed.de)). Bei Spielerfragen zeigt das Tippspiel automatisch Quelle und Lizenz an. Der Import lässt sich unter System › Einstellungen abschalten.

## Mails

Alle Mails laufen über das Notification Center, Texte und Gateway pflegt der Betreiber dort. Mitgeliefert sind Standardtexte für Tipperinnerung, Ranglisten-Mail, Tippbestätigung, Rundmail, Registrierung und Freischaltung. Tipper können Erinnerung und Ranglisten-Mail im Profil abbestellen.

## Automatik

| Aufgabe | Intervall | Befehl |
|---|---|---|
| Spielplan und Ergebnisse abgleichen | alle 5 Minuten | `tippspiel:sync` |
| Spielerkader importieren | täglich 04:30 | `tippspiel:squad` |
| Mails versenden | alle 10 Minuten | – |

Alle Aufgaben laufen über den Contao-Cron und lassen sich auch von Hand ausführen (`vendor/bin/contao-console …`).

## Styling

Das Bundle liefert ein neutrales Standard-Stylesheet mit (`bundles/cgoittippspiel/frontend.css`, Akzentfarbe Blau, helles und dunkles Aussehen). Es wird nur auf Seiten geladen, auf denen ein Tippspiel-Element steht.

- **Anpassen:** Farben, Radien und Schriften stehen als CSS-Variablen in `:where(:root)` mit Präfix `--tippspiel-` (`--tippspiel-primary`, `--tippspiel-primary-ink`, `--tippspiel-surface`, `--tippspiel-bg`, `--tippspiel-line`, `--tippspiel-text`, `--tippspiel-radius-m` und weitere; alle stehen am Anfang von `frontend.css`). Ein Theme überschreibt sie einfach in `:root`.
- **Ganz ersetzen:** Wer ein eigenes Styling mitbringt, schaltet das Stylesheet unter System › Einstellungen › Tippspiel mit „Standard-Styling abschalten" ab. Die Templates liegen unter `contao/templates` und lassen sich wie jedes Contao-Template überschreiben.

![Dunkles Aussehen](docs/images/rangliste-dunkel.jpg)

## Mitwirken

Fehler und Wünsche gerne als [Issue](https://github.com/cgoIT/contao-tippspiel-bundle/issues). Für Änderungen:

```bash
composer install
composer run all
```

Commit-Nachrichten folgen den Conventional Commits, Releases erzeugt release-please.

## Lizenz

LGPL-3.0-or-later
