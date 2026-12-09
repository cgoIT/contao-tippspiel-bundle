# Contao Tippspiel Bundle

Tippspiel für Fußball-Ligen als Erweiterung für Contao 5: Tippabgabe, Ranglisten, Tabellen, Punkteberechnung, Bonusfragen und Verwaltung der Tippeinsätze. Benutzerverwaltung und Inhaltspflege übernimmt Contao.

> Status: Grundgerüst. Die Fachlogik ist noch nicht implementiert; die Anforderungen stehen im [Pflichtenheft](docs/pflichtenheft.md).

## Voraussetzungen

- PHP 8.4 oder neuer
- Contao 5.7
- MariaDB 12

## Installation

```bash
composer require cgoit/contao-tippspiel-bundle
```

## Styling

Das Bundle liefert ein neutrales Standard-Stylesheet mit (`bundles/cgoittippspiel/frontend.css`, Akzentfarbe Blau, helles und dunkles Aussehen). Es wird nur auf Seiten geladen, auf denen ein Tippspiel-Element steht.

- **Anpassen:** Farben, Radien und Schriften stehen als CSS-Variablen in `:where(:root)` mit Präfix `--tippspiel-` (`--tippspiel-primary`, `--tippspiel-primary-ink`, `--tippspiel-surface`, `--tippspiel-bg`, `--tippspiel-line`, `--tippspiel-text`, `--tippspiel-radius-m` und weitere; alle stehen am Anfang von `frontend.css`). Ein Theme überschreibt sie einfach in `:root`.
- **Ganz ersetzen:** Wer ein eigenes Styling mitbringt, schaltet das Stylesheet unter System > Einstellungen > Tippspiel mit „Standard-Styling abschalten" ab.

## Entwicklung

```bash
composer install
composer run ecs
composer run phpstan
composer run tests
```

## Lizenz

LGPL-3.0-or-later
