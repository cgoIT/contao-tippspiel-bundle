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

use Cgoit\TippspielBundle\Prize\PrizeService;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;

/**
 * Kopfzeile der Einsatzliste einer Saison: wer hat bezahlt, was ist offen.
 */
class StakeHeaderListener
{
    public function __construct(
        private readonly Connection $db,
        private readonly PrizeService $prizes,
    ) {
    }

    /**
     * @param array<string, string> $add
     *
     * @return array<string, string>
     */
    #[AsCallback('tl_tippspiel_stake', 'list.sorting.header')]
    public function __invoke(array $add, DataContainer $dc): array
    {
        $season = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = ?', [(int) $dc->id]);

        if (false === $season) {
            return $add;
        }

        $add = PrizeListener::euroHeader($add);
        $p = $this->prizes->payments($season);
        $euro = static fn (float $v): string => number_format($v, 2, ',', '.').' €';

        $add['Zahlungen'] = \sprintf('%d von %d Zahlungspflichtigen (%s von %s)', $p['paid'], $p['due'], $euro($p['paidSum']), $euro($p['stake'] * $p['due']));
        $add['Noch offen'] = [] === $p['open'] ? '–' : implode(', ', $p['open']);

        return $add;
    }
}
