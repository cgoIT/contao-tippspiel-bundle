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

use Cgoit\TippspielBundle\Champion\ChampionService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Ranking\MatchdayRankingService;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Spieltagsrangliste mit den Tipps und Punkten je Spiel.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielMatchdayRankingController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly MatchdayRankingService $ranking,
        private readonly ChampionService $champions,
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

        $matchdays = $this->predictions->matchdays((int) $season['id']);
        $matchday = $request->query->getInt('matchday');

        if (!\in_array($matchday, $matchdays, true)) {
            $matchday = $this->ranking->defaultMatchday((int) $season['id']);
        }

        $index = array_search($matchday, $matchdays, true);
        $data = $this->ranking->build($season, $matchday, (int) $user->id, true, true);

        $template->set('matchday', $matchday);
        $template->set('previous', false !== $index && isset($matchdays[$index - 1]) ? $matchdays[$index - 1] : null);
        $template->set('next', false !== $index && isset($matchdays[$index + 1]) ? $matchdays[$index + 1] : null);
        $template->set('fixtures', $data['fixtures']);
        $template->set('rows', $data['rows']);
        $template->set('has_bonus', [] !== array_filter($data['rows'], static fn (array $r): bool => 0 !== $r['bonus']));
        $template->set('has_live', [] !== array_filter($data['fixtures'], static fn (array $f): bool => $f['isLive']));
        $template->set('stars', $this->champions->stars());
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
