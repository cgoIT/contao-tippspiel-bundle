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

use Cgoit\TippspielBundle\Member\DeletedMember;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Date;
use Contao\Input;
use Doctrine\DBAL\Connection;

/**
 * Einsatzliste einer Saison: alle Zahlungspflichtigen stehen drin, bezahlt wird umgeschaltet.
 */
class StakeListener
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Beim Öffnen der Liste fehlende Einträge anlegen und unbezahlte Einträge von Mitgliedern entfernen, die deaktiviert wurden oder nicht mehr zahlen müssen.
     */
    #[AsCallback('tl_tippspiel_stake', 'config.onload')]
    public function sync(DataContainer|null $dc = null): void
    {
        if (null === $dc || !$dc->id || null !== Input::get('act') || null !== Input::get('key')) {
            return;
        }

        // Die Liste einer abgeschlossenen Saison bleibt, wie sie ist
        if (!(int) $this->db->fetchOne('SELECT active FROM tl_tippspiel_season WHERE id = ?', [(int) $dc->id])) {
            return;
        }

        // Teilnehmer = zahlungspflichtig und nicht deaktiviert (auch während der Saison)
        $eligible = "SELECT id FROM tl_member WHERE tippspielPaysStake = 1 AND disable = ''";

        $this->db->executeStatement("INSERT IGNORE INTO tl_tippspiel_stake (pid, tstamp, member) SELECT ?, ?, id FROM ($eligible) e", [(int) $dc->id, time()]);
        $this->db->executeStatement("DELETE FROM tl_tippspiel_stake WHERE pid = ? AND paid = 0 AND member NOT IN ($eligible)", [(int) $dc->id]);
    }

    /**
     * Nach dem Speichern und nach dem Umschalten: Tagesdatum beim Bezahlen, Datum weg beim Zurücksetzen.
     */
    #[AsCallback('tl_tippspiel_stake', 'config.onsubmit')]
    public function stamp(DataContainer $dc): void
    {
        $row = $this->db->fetchAssociative('SELECT paid, paidAt FROM tl_tippspiel_stake WHERE id = ?', [(int) $dc->id]);

        if (false === $row) {
            return;
        }

        if ($row['paid'] && !$row['paidAt']) {
            $this->db->update('tl_tippspiel_stake', ['paidAt' => strtotime('today')], ['id' => (int) $dc->id]);
        } elseif (!$row['paid'] && $row['paidAt']) {
            $this->db->update('tl_tippspiel_stake', ['paidAt' => 0], ['id' => (int) $dc->id]);
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    #[AsCallback('tl_tippspiel_stake', 'list.sorting.child_record')]
    public function label(array $row): string
    {
        $name = (string) $this->db->fetchOne('SELECT username FROM tl_member WHERE id = ?', [(int) $row['member']]) ?: DeletedMember::NAME;

        $state = $row['paid']
            ? \sprintf('<span class="tl_green">bezahlt am %s</span>', Date::parse(Date::getNumericDateFormat(), (int) $row['paidAt']))
            : '<span class="tl_red">offen</span>';

        return \sprintf('%s &nbsp; %s %s', $name, $state, '' === $row['note'] ? '' : '<span class="tl_gray">'.htmlspecialchars((string) $row['note']).'</span>');
    }
}
