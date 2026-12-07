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

use Cgoit\TippspielBundle\Champion\MemberOverviewService;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tipperübersicht: alle Tipper mit Meistersternen, Mitglied seit und Saisons.
 */
#[AsFrontendModule(category: 'tippspiel')]
class TippspielMembersController extends AbstractFrontendModuleController
{
    public function __construct(private readonly MemberOverviewService $overview)
    {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $login = $this->getUser() instanceof FrontendUser;

        $template->set('login_required', !$login);
        $template->set('members', $login ? $this->overview->members() : []);

        return $template->getResponse();
    }
}
