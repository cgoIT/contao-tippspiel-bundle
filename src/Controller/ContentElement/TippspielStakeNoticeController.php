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
 * Hinweis „Einsatz noch nicht bezahlt“: zeigt den konfigurierten Text nur dem angemeldeten Mitglied, das den Einsatz schuldet.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielStakeNoticeController extends AbstractContentElementController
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

        if (!$user instanceof FrontendUser || false === $season || !$this->prizes->owes($season, (int) $user->id)) {
            return new Response();
        }

        $template->set('message', (string) $model->text);
        $template->set('stake', (float) $season['stakeAmount']);

        return $template->getResponse();
    }
}
