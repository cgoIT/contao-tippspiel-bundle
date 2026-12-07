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

use Cgoit\TippspielBundle\Champion\MemberOverviewService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tipperübersicht: alle Tipper mit Meistersternen, Mitglied seit und Saisons.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielMembersController extends AbstractContentElementController
{
    public function __construct(
        private readonly MemberOverviewService $overview,
        private readonly PredictionService $predictions,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $login = $this->getUser() instanceof FrontendUser;
        $season = $this->predictions->season((int) $model->tippspielSeason);

        $template->set('login_required', !$login);
        $template->set('no_season', false === $season);
        $template->set('show_real_name', (bool) $model->tippspielShowRealName);
        $template->set('members', $login && false !== $season ? $this->overview->members((int) $season['id']) : []);

        return $template->getResponse();
    }
}
