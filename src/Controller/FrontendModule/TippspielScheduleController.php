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
 * Spielplan eines Spieltags mit Ergebnissen; zeigt zunächst den Spieltag mit dem nächsten Anstoß.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielScheduleController extends AbstractFrontendModuleController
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

        $matchdays = $this->predictions->matchdays((int) $season['id']);
        $matchday = $request->query->getInt('matchday');

        if (!\in_array($matchday, $matchdays, true)) {
            $matchday = $this->predictions->currentMatchday((int) $season['id']);
        }

        $index = array_search($matchday, $matchdays, true);

        $template->set('matchday', $matchday);
        $template->set('previous', false !== $index && isset($matchdays[$index - 1]) ? $matchdays[$index - 1] : null);
        $template->set('next', false !== $index && isset($matchdays[$index + 1]) ? $matchdays[$index + 1] : null);
        $template->set('fixtures', $this->league->schedule((int) $season['id'], $matchday));
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
