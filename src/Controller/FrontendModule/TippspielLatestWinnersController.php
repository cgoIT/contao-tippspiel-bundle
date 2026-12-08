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
use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kompaktes Modul für Startseite und Layout-Spalten: die Sieger der zuletzt beendeten Spieltage (Anzahl einstellbar).
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielLatestWinnersController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly MatchdayWinnersService $winners,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        $template->set('login_required', !$user instanceof FrontendUser);
        $template->set('no_season', false === $season);

        $matchdays = $user instanceof FrontendUser && false !== $season ? array_reverse($this->winners->build($season)['matchdays']) : [];
        $limit = (int) $model->tippspielMatchdays;

        // neueste zuerst; 0 = alle beendeten Spieltage
        $template->set('matchdays', $limit > 0 ? \array_slice($matchdays, 0, $limit) : $matchdays);
        $template->set('own_id', $user instanceof FrontendUser ? (int) $user->id : 0);

        return $template->getResponse();
    }
}
