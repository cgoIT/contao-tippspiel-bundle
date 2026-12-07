<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Command;

use Cgoit\TippspielBundle\DataSource\DataSourceException;
use Cgoit\TippspielBundle\DataSource\ImportReport;
use Cgoit\TippspielBundle\DataSource\SeasonImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('tippspiel:sync', 'Gleicht Spielplan und Ergebnisse einer oder aller aktiven Saisons mit der Datenquelle ab')]
class SyncSeasonCommand extends Command
{
    public function __construct(private readonly SeasonImporter $importer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('season', InputArgument::OPTIONAL, 'ID der Saison; ohne Angabe alle aktiven Saisons')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Nur anzeigen, was sich ändern würde')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        if (null !== $input->getArgument('season')) {
            $seasonId = (int) $input->getArgument('season');

            try {
                $results = [$seasonId => $this->importer->import($seasonId, $dryRun)];
            } catch (DataSourceException $e) {
                $results = [$seasonId => $e];
            }
        } else {
            $results = $this->importer->importActive($dryRun);
        }

        $failed = false;

        foreach ($results as $seasonId => $result) {
            if ($result instanceof ImportReport) {
                $io->section(\sprintf('Saison %d%s', $seasonId, $dryRun ? ' (Probelauf, nichts gespeichert)' : ''));
                $io->definitionList(
                    ['Vereine neu / geändert' => $result->clubsCreated.' / '.$result->clubsUpdated],
                    ['Vereine der Saison zugeordnet' => $result->seasonClubsAdded],
                    ['Spiele neu / geändert / unverändert' => $result->fixturesCreated.' / '.$result->fixturesUpdated.' / '.$result->fixturesUnchanged],
                    ['Spiele nicht mehr in der Quelle' => $result->fixturesMissingInSource],
                    ['Tore geschrieben' => $result->goalsWritten],
                );
            } else {
                $failed = true;
                $io->error(\sprintf('Saison %d: %s', $seasonId, $result->getMessage()));
            }
        }

        if ([] === $results) {
            $io->note('Keine aktive Saison mit Liga-Kennung gefunden.');
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
