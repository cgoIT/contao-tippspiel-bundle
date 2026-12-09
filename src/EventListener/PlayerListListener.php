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

use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Message;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

/**
 * Spielerliste im Backend: Vereine je Saison als Spalte, Kennzeichnung und Filter für Spieler ohne Zuordnung zur Datenquelle.
 */
class PlayerListListener
{
    private const string SESSION_KEY = 'tippspiel_player_unlinked';

    public function __construct(
        private readonly Connection $db,
        private readonly RequestStack $requestStack,
        private readonly RouterInterface $router,
    ) {
    }

    /**
     * Setzt den Filter „ohne Zuordnung“ (bleibt in der Sitzung erhalten) und weist in der Liste auf Torschützen ohne Spieler hin.
     */
    #[AsCallback('tl_tippspiel_player', 'config.onload')]
    public function onLoad(): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $session = $this->requestStack->getSession();

        if (null !== $request && $request->query->has('unlinked')) {
            $session->set(self::SESSION_KEY, $request->query->getBoolean('unlinked'));
        }

        if ($this->active()) {
            $GLOBALS['TL_DCA']['tl_tippspiel_player']['list']['sorting']['filter'][] = ['id NOT IN (SELECT pid FROM tl_tippspiel_player_source WHERE pid > ?)', 0];
        }

        if (null === $request || $request->query->has('act')) {
            return;
        }

        $scorers = $this->db->fetchAllKeyValue(
            "SELECT DISTINCT g.scorerExternalId, g.scorer FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid JOIN tl_tippspiel_season s ON s.id = f.pid
             LEFT JOIN tl_tippspiel_player_source p ON p.externalId = g.scorerExternalId
             WHERE s.active = 1 AND g.ownGoal = 0 AND g.scorerExternalId > 0 AND g.scorer <> '' AND p.id IS NULL ORDER BY g.scorer",
        );

        if ([] !== $scorers) {
            $parts = [];

            foreach ($scorers as $id => $name) {
                $parts[] = \sprintf('%s (%d)', htmlspecialchars(trim((string) $name)), $id);
            }

            Message::addInfo(\sprintf($GLOBALS['TL_LANG']['tl_tippspiel_player']['unlinkedScorers'], implode(', ', $parts)));
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>         $args die von Contao bereits aufbereiteten Spalten: Name, Geburtsdatum, Verein, Kennungen
     *
     * @return list<string>
     */
    #[AsCallback('tl_tippspiel_player', 'list.label.label_callback')]
    public function label(array $row, string $label, DataContainer $dc, array $args): array
    {
        $clubs = $this->db->fetchAllAssociative(
            'SELECT c.name, s.yearStart FROM tl_tippspiel_squad q JOIN tl_tippspiel_club c ON c.id = q.club JOIN tl_tippspiel_season s ON s.id = q.pid WHERE q.player = ? ORDER BY s.yearStart DESC',
            [$row['id']],
        );

        $args[2] = implode(', ', array_map(static fn (array $c): string => \sprintf('%s (%d/%02d)', $c['name'], $c['yearStart'], ($c['yearStart'] + 1) % 100), $clubs)) ?: '-';

        $ids = $this->db->fetchFirstColumn('SELECT externalId FROM tl_tippspiel_player_source WHERE pid = ? ORDER BY externalId', [$row['id']]);

        if ([] === $ids) {
            $args[0] = '<span class="tl_red">'.$args[0].'</span>';
            $args[3] = '<span class="tl_red">'.$GLOBALS['TL_LANG']['tl_tippspiel_player']['notLinked'].'</span>';
        } else {
            $args[3] = implode(', ', $ids);
        }

        return $args;
    }

    #[AsCallback('tl_tippspiel_player', 'list.global_operations.unlinked.button')]
    public function filterButton(DataContainerOperation $operation): void
    {
        $active = $this->active();
        $lang = $GLOBALS['TL_LANG']['tl_tippspiel_player'][$active ? 'linked' : 'unlinked'];

        $operation['label'] = $lang[0];
        $operation['title'] = $lang[1];
        $operation->setUrl($this->router->generate('contao_backend', ['do' => 'tippspiel_player', 'unlinked' => $active ? 0 : 1]));
    }

    private function active(): bool
    {
        return (bool) $this->requestStack->getSession()->get(self::SESSION_KEY, false);
    }
}
