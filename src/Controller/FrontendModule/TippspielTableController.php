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

use Cgoit\TippspielBundle\League\LeagueService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ligatabelle, berechnet aus den Ergebnissen; über den Stichtag lässt sich jeder Spieltag ansehen.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielTableController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly LeagueService $league,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $season = $this->predictions->season((int) $model->tippspielSeason);
        $template->set('no_season', false === $season);

        if (false === $season) {
            return $template->getResponse();
        }

        $rated = $this->league->ratedMatchdays((int) $season['id']);

        $selected = $request->query->getInt('matchday');
        $selected = \in_array($selected, $rated, true) ? $selected : ($rated[\count($rated) - 1] ?? 0);

        $data = 0 < $selected ? $this->league->table($season, $selected) : ['rows' => [], 'live' => false];

        $template->set('season', $season);
        $template->set('rows', $data['rows']);
        $template->set('live', $data['live']);
        $template->set('matchdays', $rated);
        $template->set('selected', $selected);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
