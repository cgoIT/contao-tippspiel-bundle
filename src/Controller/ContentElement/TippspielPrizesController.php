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
use Cgoit\TippspielBundle\Prize\PrizeService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Einsatz, Pott und Gewinnverteilung nach dem aktuellen Stand; das angemeldete Mitglied ist hervorgehoben.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielPrizesController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly PrizeService $prizes,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        $template->set('login_required', !$user instanceof FrontendUser);
        $template->set('no_season', false === $season);
        $template->set('inactive', false !== $season && !(int) $season['prizesActive']);

        // Abgeschlossene Saisons zeigen keine Beträge mehr; die Reihenfolge steht in Rang- und Siegerliste
        $template->set('closed', false !== $season && !(int) $season['active']);

        if (!$user instanceof FrontendUser || false === $season || !(int) $season['prizesActive'] || !(int) $season['active']) {
            return $template->getResponse();
        }

        $template->set('season', $season);
        $template->set('own_id', (int) $user->id);
        $template->set('data', $this->prizes->distribution($season, (int) $user->id));

        return $template->getResponse();
    }
}
