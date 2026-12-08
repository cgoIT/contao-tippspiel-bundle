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
 * Die ersten Plätze der Saisonrangliste, dazu die eigene Zeile, wenn sie außerhalb steht.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielTopRankingController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly SeasonRankingService $rankings,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        if (!$user instanceof FrontendUser || false === $season) {
            return new Response();
        }

        $built = $this->rankings->build($season, (int) $user->id);
        $count = max(1, (int) $model->tippspielTopCount);
        $own = array_values(array_filter(\array_slice($built['rows'], $count), static fn (array $r): bool => $r['own']));

        $template->set('rows', \array_slice($built['rows'], 0, $count));
        $template->set('own', $own[0] ?? null);
        $template->set('live', $built['live']);

        return $template->getResponse();
    }
}
