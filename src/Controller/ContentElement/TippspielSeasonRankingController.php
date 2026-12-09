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

use Cgoit\TippspielBundle\Champion\ChampionService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saisonrangliste; über den Stichtag lässt sich der Stand nach jedem Spieltag ansehen.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielSeasonRankingController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly SeasonRankingService $ranking,
        private readonly ChampionService $champions,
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

        $rated = $this->ranking->ratedMatchdays((int) $season['id']);

        $cutoff = $request->query->getInt('matchday');
        $cutoff = \in_array($cutoff, $rated, true) ? $cutoff : null;

        $data = $this->ranking->build($season, (int) $user->id, $cutoff);

        $template->set('season', $season);
        $template->set('rows', $data['rows']);
        $template->set('stars', $this->champions->stars());
        $template->set('last_matchday', $data['lastMatchday']);
        $template->set('live', $data['live']);
        $template->set('matchdays', $rated);

        $selected = $cutoff ?? ($rated[\count($rated) - 1] ?? 0);
        $index = array_search($selected, $rated, true);

        $template->set('selected', $selected);
        $template->set('prev', false !== $index ? ($rated[$index - 1] ?? null) : null);
        $template->set('next', false !== $index ? ($rated[$index + 1] ?? null) : null);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
