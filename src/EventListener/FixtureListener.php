<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\EventListener;

use Cgoit\TippspielBundle\Fixture\FixtureStatus;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Input;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Translation\TranslatorInterface;

class FixtureListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Vereine der Saison; solange der Saison keine Vereine zugeordnet sind, alle Vereine.
     *
     * @return array<int, string>
     */
    #[AsCallback('tl_tippspiel_fixture', 'fields.homeClub.options')]
    #[AsCallback('tl_tippspiel_fixture', 'fields.awayClub.options')]
    public function clubOptions(DataContainer $dc): array
    {
        $seasonId = (int) ($dc->getCurrentRecord()['pid'] ?? 0);

        $options = $this->connection->fetchAllKeyValue(
            'SELECT c.id, c.name FROM tl_tippspiel_club c INNER JOIN tl_tippspiel_season_club sc ON sc.club = c.id WHERE sc.pid = ? ORDER BY c.name',
            [$seasonId],
        );

        return [] !== $options ? $options : $this->connection->fetchAllKeyValue('SELECT id, name FROM tl_tippspiel_club ORDER BY name');
    }

    #[AsCallback('tl_tippspiel_fixture', 'fields.awayClub.save')]
    public function validateAwayClub(mixed $value): mixed
    {
        $this->assertDifferentClubs((string) Input::post('homeClub'), (string) $value);

        return $value;
    }

    #[AsCallback('tl_tippspiel_fixture', 'fields.status.save')]
    public function validateStatus(mixed $value): mixed
    {
        $this->assertFinishedHasResult((string) $value, (string) Input::post('finalHome'), (string) Input::post('finalAway'));

        return $value;
    }

    public function assertDifferentClubs(string $home, string $away): void
    {
        if ('' !== $home && $home === $away) {
            throw new \InvalidArgumentException($this->translator->trans('ERR.tippspielSameClub', [], 'contao_default'));
        }
    }

    public function assertFinishedHasResult(string $status, string $finalHome, string $finalAway): void
    {
        if (FixtureStatus::Finished->value === $status && ('' === $finalHome || '' === $finalAway)) {
            throw new \InvalidArgumentException($this->translator->trans('ERR.tippspielFinishedWithoutResult', [], 'contao_default'));
        }
    }
}
