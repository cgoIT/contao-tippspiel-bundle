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

use Cgoit\TippspielBundle\League\LeagueService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ligatabelle, berechnet aus den Ergebnissen; über den Stichtag lässt sich jeder Spieltag ansehen.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielTableController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly LeagueService $league,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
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
        $index = array_search($selected, $rated, true);

        $template->set('selected', $selected);
        $template->set('prev', false !== $index ? ($rated[$index - 1] ?? null) : null);
        $template->set('next', false !== $index ? ($rated[$index + 1] ?? null) : null);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
