<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Controller\FrontendModule;

use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Ranking\SeasonRankingService;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saisonrangliste; über den Stichtag lässt sich der Stand nach jedem Spieltag ansehen.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielSeasonRankingController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly SeasonRankingService $ranking,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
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
        $template->set('last_matchday', $data['lastMatchday']);
        $template->set('live', $data['live']);
        $template->set('matchdays', $rated);
        $template->set('selected', $cutoff ?? ($rated[\count($rated) - 1] ?? 0));
        $template->set('base_url', strtok($request->getUri(), '?'));
        $template->set('totals', [
            'tips' => array_sum(array_column($data['rows'], 'tips')),
            'exact' => array_sum(array_column($data['rows'], 'exact')),
            'other' => array_sum(array_column($data['rows'], 'other')),
            'matchdayBonus' => array_sum(array_column($data['rows'], 'matchdayBonus')),
            'questions' => array_sum(array_column($data['rows'], 'questions')),
            'points' => array_sum(array_column($data['rows'], 'points')),
            'last' => array_sum(array_column($data['rows'], 'last')),
        ]);

        return $template->getResponse();
    }
}
