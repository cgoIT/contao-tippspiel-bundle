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

## Entwicklung

```bash
composer install
composer run ecs
composer run phpstan
composer run tests
```

## Lizenz

LGPL-3.0-or-later
