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
use Cgoit\TippspielBundle\Ranking\MatchdayWinnersService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Spieltagssieger der Saison und höchster Spieltagssieg.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielMatchdayWinnersController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly MatchdayWinnersService $winners,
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

        $data = $this->winners->build($season);
        $place = 0;

        foreach ($data['wins'] as $i => &$win) {
            $place = 0 < $i && $win['count'] === $data['wins'][$i - 1]['count'] ? $place : $i + 1;
            $win['place'] = $place;
        }

        unset($win);

        $template->set('data', $data);
        $template->set('max_wins', max(1, ...array_column($data['wins'], 'count') ?: [1]));
        $template->set('season', $season);
        $template->set('own_id', (int) $user->id);

        return $template->getResponse();
    }
}
