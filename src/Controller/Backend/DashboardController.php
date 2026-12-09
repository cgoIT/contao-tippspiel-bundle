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
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;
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
        private readonly Security $security,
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
        $card = static fn (string $key, string $icon, string $url, string $confirm = '', string $module = 'tippspiel_season'): array => ['module' => $module, 'label' => $t($key), 'desc' => $t($key.'_desc'), 'icon' => $icon, 'url' => $url, 'confirm' => '' === $confirm ? '' : $t($confirm)];
        $rt = $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue();

        $sections = [];

        if ($selected > 0) {
            $s = static fn (string $table): array => ['do' => 'tippspiel_season', 'table' => $table, 'id' => $selected];
            $action = fn (string $route): string => $this->router->generate($route, ['id' => $selected, 'rt' => $rt]);

            $sections[] = [
                'title' => $t('group_play'),
                'items' => [
                    $card('fixtures', 'children.svg', $backend($s('tl_tippspiel_fixture'))),
                    $card('import', 'sync.svg', $action('cgoit_tippspiel_import_season'), 'import_confirm'),
                ],
            ];

            $sections[] = [
                'title' => $t('group_mail'),
                'items' => [
                    $card('ranking_mail', 'resend.svg', $action('cgoit_tippspiel_send_ranking_mail'), 'ranking_mail_confirm'),
                    $card('mailings', 'resend.svg', $backend(['do' => 'tippspiel_mailing']), '', 'tippspiel_mailing'),
                ],
            ];

            $sections[] = [
                'title' => $t('group_bonus'),
                'items' => [
                    $card('bonus', 'featured.svg', $backend($s('tl_tippspiel_bonus_question'))),
                    $card('stakes', 'chart.svg', $backend($s('tl_tippspiel_stake'))),
                    $card('prizes', 'tablewizard.svg', $backend($s('tl_tippspiel_prize'))),
                ],
            ];

            $sections[] = [
                'title' => $t('group_setup'),
                'items' => [
                    $card('clubs', 'group.svg', $backend($s('tl_tippspiel_season_club'))),
                    $card('squad', 'member.svg', $backend($s('tl_tippspiel_squad'))),
                    $card('adjustments', 'edit.svg', $backend($s('tl_tippspiel_adjustment'))),
                    $card('edit', 'header.svg', $backend(['do' => 'tippspiel_season', 'act' => 'edit', 'id' => $selected])),
                ],
            ];
        }

        $sections[] = [
            'title' => $t('master'),
            'items' => [
                $card('all_seasons', 'folderC.svg', $backend(['do' => 'tippspiel_season'])),
                $card('all_clubs', 'group.svg', $backend(['do' => 'tippspiel_club']), '', 'tippspiel_club'),
                $card('all_players', 'member.svg', $backend(['do' => 'tippspiel_player']), '', 'tippspiel_player'),
            ],
        ];

        // Nur Karten zeigen, für deren Modul der Benutzer ein Recht hat; leere Gruppen entfallen
        foreach ($sections as $i => $section) {
            $sections[$i]['items'] = array_values(array_filter($section['items'], fn (array $c): bool => $this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, $c['module'])));
        }

        $sections = array_values(array_filter($sections, static fn (array $section): bool => [] !== $section['items']));

        $hints = [];
        $synced = $selected > 0 ? $this->db->fetchAssociative('SELECT lastSyncAt, lastSquadAt FROM tl_tippspiel_season WHERE id = ?', [$selected]) : false;
        $when = static fn (mixed $ts): string => (int) $ts > 0 ? date('d.m.Y H:i', (int) $ts) : '–';

        if ($selected > 0) {
            $hints[] = [
                'label' => $t('hint_scorers'),
                'url' => $backend(['do' => 'tippspiel_player', 'unlinked' => 1]),
                'count' => (int) $this->db->fetchOne(
                    'SELECT COUNT(DISTINCT g.scorerExternalId) FROM tl_tippspiel_goal g JOIN tl_tippspiel_fixture f ON f.id = g.pid LEFT JOIN tl_tippspiel_player_source s ON s.externalId = g.scorerExternalId WHERE f.pid = ? AND g.ownGoal = 0 AND g.scorerExternalId > 0 AND s.id IS NULL',
                    [$selected],
                ),
            ];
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
            'syncs' => false === $synced ? [] : [
                ['label' => $t('last_sync'), 'when' => $when($synced['lastSyncAt'])],
                ['label' => $t('last_squad'), 'when' => $when($synced['lastSquadAt'])],
            ],
        ]);
    }
}
