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

use Cgoit\TippspielBundle\Bonus\BonusPredictionService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bonus-Rangliste: Gesamtwertung und je Frage die Antworten der Tipper mit Abgabezeit und Punkten.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielBonusRankingController extends AbstractContentElementController
{
    public function __construct(
        private readonly BonusPredictionService $bonus,
        private readonly PredictionService $predictions,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $user = $this->getUser();
        $season = $this->predictions->season((int) $model->tippspielSeason);

        $template->set('login_required', !$user instanceof FrontendUser);
        $template->set('no_season', false === $season);

        if (!$user instanceof FrontendUser || false === $season) {
            return $template->getResponse();
        }

        $overview = $this->bonus->overview((int) $season['id'], (int) $user->id);
        $ids = array_column($overview['questions'], 'id');

        $selected = $request->query->getInt('frage');
        $selected = \in_array($selected, $ids, true) ? $selected : ($ids[0] ?? 0);

        $template->set('questions', $overview['questions']);
        $template->set('ranking', $overview['ranking']);
        $template->set('selected', $selected);
        $template->set('own_id', (int) $user->id);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
