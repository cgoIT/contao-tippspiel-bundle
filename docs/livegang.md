# Livegang-Plan (P4.1)

Ziel: Das neue System läuft zuerst parallel zum Altsystem, nur für den Betreiber erreichbar. Am Saisonende wird das Altsystem abgeschaltet, das neue freigegeben.

## Phase A – lokal (alles auf dem Entwicklungsrechner)
1. Produktive Datenbank des Altsystems exportieren und im lokalen Altsystem (`gw.ddev.site`) einspielen.
2. `setup/import-lokal/run.sh` ausführen.
   - `check-unveraendert.sh vorher` davor, `check-unveraendert.sh nachher` danach. Es muss „OK“ melden: Seiten, Artikel, Inhalte, Module, Layouts, Formulare, Benachrichtigungen, Vereinskürzel, Anzeigenamen (Hamburg, Schalke) und Saisonregeln bleiben unverändert.
   - `reset.sql` entfernt vor dem Import alle Tipper (auch Testmitglieder) samt Tipps, Bonusfragen/-tipps, Einsätzen und Mailprotokoll. Backend-Benutzer bleiben.
   - Danach prüfen: Ranglisten und Spieltagssieger gegen das Altsystem (Regressionsskripte in `setup/import-lokal/regression`).
3. Staging-Schema `altbestand` vor dem Kopieren entfernen (`DROP_ALTBESTAND=1`), es enthält personenbezogene Altdaten.

## Phase B – Server, Parallelbetrieb (nicht öffentlich)
1. Neues System (Datenbank + Dateien) auf den Server übertragen.
2. Zugriffsschutz: nur für den Betreiber erreichbar (IP-Beschränkung oder Basic Auth), `noindex`.
3. Alle E-Mails gehen an Mailpit, nie an echte Adressen (Mailer-DSN, Prüfung durch eine Testregistrierung).
4. `contao:migrate`, `cache:clear`, Messenger-Worker und Cron für den Spielplan-Sync (OpenLigaDB) einrichten.
5. Inkrementelles Deltaskript: überträgt wiederholt nur Änderungen des Altsystems in das neue (Tipps und Bonustipps, ggf. neue Mitglieder und Einsätze). Spielergebnisse und Spielplan kommen weiter von OpenLigaDB. Danach Ergebnisse (Tipppunkte, Ranglisten) mit dem Altsystem abgleichen.
   - Lokal liegt es als `setup/import-lokal/delta.sh` und `delta.sql` der Installation. Es holt die neueste Nachtsicherung des Altsystems (`.sql.gz`), lädt sie in ein temporäres Schema `altbestand`, gleicht nur an (nichts wird gelöscht) und entfernt das Schema wieder. Der Lauf meldet neue und geänderte Mitglieder, Tipps und Bonustipps.
   - Auf dem Server im MariaDB-Container: `BACKUP_DIR=<Verzeichnis> DB=<Schema> ./delta.sh`. Beim finalen Umschalten ist vorher ein frischer Dump nötig, die Nachtsicherung ist bis zu 24 Stunden alt.

## Phase C – Umschalten am Saisonende
1. Letztes Delta einspielen, Abgleich, Altsystem offline.
2. Neues System freigeben (Schutz entfernen, echter Mailer, Domain umstellen).
3. Mitglieder informieren: ihre Altpasswörter sind nicht übernommen (Passwort-vergessen-Ablauf oder Einladungsmail).

## Vor Phase B zu prüfen
- Seiten 401 und allgemeine Fehlerseite.
- Bonusfragen-Staffeln (z. B. Herbstmeister mit 0 Punkten).
- Impressum und Datenschutz rechtlich (Hoster, Logfiles).
- Liveanzeigen mobil, HTML-Rundmail als echte Testmail, Backend mit TinyMCE.

## Nur in der Installation vorhanden (muss mit übertragen werden)
`setup/*.sql`, `theme/` inkl. `theme.js`, `templates/`, `favicon.svg`, Symlinks, Sprachdatei `de/default.php`.
