<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Controller\ContentElement;

use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\PageModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profil des angemeldeten Tippers: eigene Statistik der Saison und gespeicherte Daten, mit Link zur Bearbeitung.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielMemberStatsController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly SeasonRankingService $ranking,
        private readonly MatchdayWinnersService $winners,
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urlGenerator,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        $template->set('login_required', !$user instanceof FrontendUser);
        $template->set('no_season', false === $season);

        if (!$user instanceof FrontendUser || false === $season) {
            return $template->getResponse();
        }

        $own = null;

        foreach ($this->ranking->build($season, (int) $user->id)['rows'] as $row) {
            if ($row['own']) {
                $own = $row;
            }
        }

        $wins = 0;

        foreach ($this->winners->build($season)['wins'] as $entry) {
            if ($entry['member'] === (int) $user->id) {
                $wins = $entry['count'];
            }
        }

        $editPage = $this->framework->getAdapter(PageModel::class)->findById((int) $model->jumpTo);

        $template->set('season', $season);
        $template->set('stats', $own);
        $template->set('wins', $wins);
        $template->set('profile', [
            'username' => $user->username,
            'name' => trim($user->firstname.' '.$user->lastname),
            'email' => $user->email,
            'reminder' => (bool) $user->tippspielMailReminder,
            'ranking' => (bool) $user->tippspielMailRanking,
        ]);

        $template->set('edit_url', $editPage instanceof PageModel ? $this->urlGenerator->generate($editPage) : null);

        return $template->getResponse();
    }
}
