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

use Cgoit\TippspielBundle\Prize\Money;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;

/**
 * Gewinnverteilung der Saison: Platz vorbelegen, Beträge je nach Verteilungsart beschriften.
 */
class PrizeListener
{
    public function __construct(private readonly Connection $db)
    {
    }

    #[AsCallback('tl_tippspiel_prize', 'fields.place.load')]
    public function suggestPlace(mixed $value, DataContainer $dc): mixed
    {
        if ((int) $value > 0) {
            return $value;
        }

        return 1 + (int) $this->db->fetchOne('SELECT MAX(place) FROM tl_tippspiel_prize WHERE pid = ?', [(int) $dc->activeRecord?->pid]);
    }

    /**
     * @param array<string, mixed> $row
     */
    #[AsCallback('tl_tippspiel_prize', 'list.sorting.child_record')]
    public function label(array $row): string
    {
        $fixed = 'fixed' === $this->db->fetchOne('SELECT prizeMode FROM tl_tippspiel_season WHERE id = ?', [(int) $row['pid']]);

        return \sprintf('%d. Platz <span class="tl_gray">%s %s</span>', $row['place'], Money::format($row['amount']), $fixed ? '€' : '%');
    }

    /**
     * @param array<string, string> $add
     *
     * @return array<string, string>
     */
    #[AsCallback('tl_tippspiel_prize', 'list.sorting.header')]
    public function header(array $add): array
    {
        return self::euroHeader($add);
    }

    /**
     * Der Einsatz in der Kopfzeile kommt roh aus der Datenbank (20.00); deutsch formatieren.
     *
     * @param array<string, string> $add
     *
     * @return array<string, string>
     */
    public static function euroHeader(array $add): array
    {
        $label = $GLOBALS['TL_LANG']['tl_tippspiel_season']['stakeAmount'][0] ?? 'Einsatz';

        if (isset($add[$label])) {
            $add[$label] = Money::format($add[$label]).' €';
        }

        return $add;
    }
}
