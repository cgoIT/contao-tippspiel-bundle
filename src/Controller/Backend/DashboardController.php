<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Controller\Backend;

use Contao\CoreBundle\Controller\Backend\AbstractBackendController;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Startseite des Tippspiel-Bereichs im Backend: Einstieg in die Listen einer Saison, Stammdaten und Hinweise.
 */
#[Route('/%contao.backend.route_prefix%/tippspiel', name: 'cgoit_tippspiel_dashboard', defaults: ['_scope' => 'backend'], methods: ['GET'])]
class DashboardController extends AbstractBackendController
{
    public function __construct(
        private readonly Connection $db,
        private readonly RouterInterface $router,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'contao.csrf.token_manager')]
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(param: 'contao.csrf_token_name')]
        private readonly string $csrfTokenName,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $seasons = $this->db->fetchAllKeyValue('SELECT id, title FROM tl_tippspiel_season ORDER BY yearStart DESC, id DESC');
        $selected = (int) $request->query->get('season');

        if (!isset($seasons[$selected])) {
            $selected = (int) ($this->db->fetchOne('SELECT id FROM tl_tippspiel_season WHERE active = 1 ORDER BY yearStart DESC, id DESC LIMIT 1') ?: array_key_first($seasons) ?? 0);
        }

        $t = fn (string $key): string => $this->translator->trans('tippspiel_dashboard.'.$key, [], 'contao_tippspiel_dashboard');
        $backend = fn (array $params): string => $this->router->generate('contao_backend', $params);
        $rt = $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue();

        $sections = [];

        if ($selected > 0) {
            $s = static fn (string $table): array => ['do' => 'tippspiel_season', 'table' => $table, 'id' => $selected];

            $sections[] = ['title' => $t('season'), 'items' => [
                ['label' => $t('fixtures'), 'url' => $backend($s('tl_tippspiel_fixture'))],
                ['label' => $t('clubs'), 'url' => $backend($s('tl_tippspiel_season_club'))],
                ['label' => $t('squad'), 'url' => $backend($s('tl_tippspiel_squad'))],
                ['label' => $t('bonus'), 'url' => $backend($s('tl_tippspiel_bonus_question'))],
                ['label' => $t('stakes'), 'url' => $backend($s('tl_tippspiel_stake'))],
                ['label' => $t('prizes'), 'url' => $backend($s('tl_tippspiel_prize'))],
                ['label' => $t('adjustments'), 'url' => $backend($s('tl_tippspiel_adjustment'))],
                ['label' => $t('edit'), 'url' => $backend(['do' => 'tippspiel_season', 'act' => 'edit', 'id' => $selected])],
            ], 'actions' => [
                ['label' => $t('import'), 'url' => $this->router->generate('cgoit_tippspiel_import_season', ['id' => $selected, 'rt' => $rt]), 'confirm' => $t('import_confirm')],
                ['label' => $t('ranking_mail'), 'url' => $this->router->generate('cgoit_tippspiel_send_ranking_mail', ['id' => $selected, 'rt' => $rt]), 'confirm' => $t('ranking_mail_confirm')],
            ]];
        }

        $sections[] = ['title' => $t('master'), 'items' => [
            ['label' => $t('all_seasons'), 'url' => $backend(['do' => 'tippspiel_season'])],
            ['label' => $t('all_clubs'), 'url' => $backend(['do' => 'tippspiel_club'])],
            ['label' => $t('all_players'), 'url' => $backend(['do' => 'tippspiel_player'])],
            ['label' => $t('mailings'), 'url' => $backend(['do' => 'tippspiel_mailing'])],
        ]];

        $hints = [];

        if ($selected > 0) {
            $hints[] = ['label' => $t('hint_scorers'), 'url' => $backend(['do' => 'tippspiel_player', 'unlinked' => 1]), 'count' => (int) $this->db->fetchOne(
                'SELECT COUNT(DISTINCT g.scorerExternalId) FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid LEFT JOIN tl_tippspiel_player_source s ON s.externalId = g.scorerExternalId WHERE f.pid = ? AND g.ownGoal = 0 AND g.scorerExternalId > 0 AND s.id IS NULL',
                [$selected],
            )];
        }

        $hints[] = ['label' => $t('hint_clubs'), 'url' => $backend(['do' => 'tippspiel_club']), 'count' => (int) $this->db->fetchOne("SELECT COUNT(*) FROM tl_tippspiel_club WHERE abbreviation = ''")];
        $hints[] = ['label' => $t('hint_members'), 'url' => $backend(['do' => 'member']), 'count' => (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_member WHERE tippspielPending = 1')];

        return $this->render('@Contao/backend/tippspiel_dashboard.html.twig', [
            'title' => $t('title'),
            'headline' => $t('title'),
            'seasons' => $seasons,
            'selected' => $selected,
            'sections' => $sections,
            'hints' => $hints,
        ]);
    }
}
