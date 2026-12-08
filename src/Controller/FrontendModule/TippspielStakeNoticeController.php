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
use Cgoit\TippspielBundle\Prize\PrizeService;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hinweis „Einsatz noch nicht bezahlt“, zum Beispiel als Banner im Layout: zeigt den Text nur dem angemeldeten Mitglied, das den Einsatz schuldet.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielStakeNoticeController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly PrizeService $prizes,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        if (!$user instanceof FrontendUser || false === $season || !$this->prizes->owes($season, (int) $user->id)) {
            return new Response();
        }

        $template->set('message', (string) $model->tippspielStakeText);
        $template->set('stake', (float) $season['stakeAmount']);

        return $template->getResponse();
    }
}
