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
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Date;
use Contao\FrontendUser;
use Contao\ModuleModel;
use Contao\PageModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aktueller Spieltag mit Tippschluss und der Zahl der noch offenen Tipps des angemeldeten Tippers.
 */
#[AsFrontendModule('tippspiel_status', category: 'tippspiel')]
class TippspielMatchdayStatusController extends AbstractFrontendModuleController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly ContentUrlGenerator $urls,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        if (!$user instanceof FrontendUser || false === $season) {
            return new Response();
        }

        $matchday = $this->predictions->currentMatchday((int) $season['id']);
        $open = array_filter($this->predictions->fixtures($season, $matchday, (int) $user->id), static fn (array $f): bool => $f['open']);

        $template->set('matchday', $matchday);
        $closes = [] === $open ? null : (int) min(array_column($open, 'closesAt'));

        $template->set('closes_at', $closes);
        $template->set('closes_label', null === $closes ? '' : Date::parse('D, d.m. H:i', $closes));
        $template->set('open_games', \count($open));
        $template->set('missing', \count(array_filter($open, static fn (array $f): bool => null === $f['tipHome'])));
        $template->set('tip_url', $this->tipUrl((int) $model->jumpTo));

        return $template->getResponse();
    }

    private function tipUrl(int $pageId): string|null
    {
        $page = 0 < $pageId ? PageModel::findById($pageId) : null;

        return $page instanceof PageModel ? $this->urls->generate($page) : null;
    }
}
