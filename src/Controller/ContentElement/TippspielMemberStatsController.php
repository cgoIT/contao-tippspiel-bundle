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
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Statistik eines Mitspielers in der Saison: standardmäßig die eigene, über die Auswahl die jedes Tippers der Rangliste.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielMemberStatsController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly SeasonRankingService $ranking,
        private readonly MatchdayWinnersService $winners,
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

        $rows = $this->ranking->build($season, (int) $user->id)['rows'];
        $requested = $request->query->getInt('member', (int) $user->id);
        $selected = null;

        foreach ($rows as $row) {
            if ($row['member'] === $requested) {
                $selected = $row;
            }
        }

        $wins = 0;

        foreach ($this->winners->build($season)['wins'] as $entry) {
            if ($entry['member'] === $requested) {
                $wins = $entry['count'];
            }
        }

        $template->set('season', $season);
        $template->set('rows', $rows);
        $template->set('selected', $selected);
        $template->set('selected_id', $requested);
        $template->set('wins', $wins);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
