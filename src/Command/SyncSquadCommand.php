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

use Cgoit\TippspielBundle\Squad\SquadImporter;
use Cgoit\TippspielBundle\Squad\SquadSettings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('tippspiel:squad', 'Importiert die Spielerkader einer oder aller aktiven Saisons aus der hinterlegten Wikipedia-Seite')]
class SyncSquadCommand extends Command
{
    public function __construct(
        private readonly SquadImporter $importer,
        private readonly SquadSettings $settings,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('season', InputArgument::OPTIONAL, 'ID der Saison; ohne Angabe alle aktiven Saisons mit Kader-Quelle');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->settings->enabled()) {
            $io->note('Der Kader-Import ist in System > Einstellungen > Tippspiel abgeschaltet.');

            return Command::SUCCESS;
        }

        try {
            $results = null !== $input->getArgument('season')
                ? [(int) $input->getArgument('season') => $this->importer->import((int) $input->getArgument('season'))]
                : $this->importer->importActive();
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $failed = false;

        foreach ($results as $seasonId => $result) {
            if ($result instanceof \Throwable) {
                $failed = true;
                $io->error(\sprintf('Saison %d: %s', $seasonId, $result->getMessage()));

                continue;
            }

            $io->section(\sprintf('Saison %d', $seasonId));
            $io->definitionList(
                ['Vereine zugeordnet' => $result['clubs']],
                ['Spieler im Kader / neu angelegt' => $result['players'].' / '.$result['created']],
                ['Antworten Spielerfragen zugeordnet' => $result['answers']],
                ['Torschützen verknüpft' => $result['goals']],
            );

            if ([] !== $result['unmatched']) {
                $io->warning('Keinem Verein zugeordnet: '.implode(', ', $result['unmatched']));
            }
        }

        if ([] === $results) {
            $io->note('Keine aktive Saison mit Kader-Quelle gefunden.');
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
