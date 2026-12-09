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
use Cgoit\TippspielBundle\Bonus\TopScorerService;
use Cgoit\TippspielBundle\Squad\WikipediaClient;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Contao\ContentModel;
use Contao\Date;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

/**
 * Bonustipps: Tippabgabe für die Bonusfragen bis zum Ende der Frage.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielBonusController extends AbstractContentElementController
{
    public function __construct(
        private readonly BonusPredictionService $bonus,
        private readonly PredictionService $predictions,
        private readonly TopScorerService $scorers,
        private readonly WikipediaClient $wikipedia,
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

        $seasonId = (int) $season['id'];
        $session = $request->getSession();
        $flashBag = $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag() : null;

        if ($request->isMethod('POST')) {
            $result = $this->bonus->save($seasonId, (int) $user->id, $request->request->all('bonus'));
            $flashBag?->set('tippspiel_bonus', [$result['saved'] + $result['deleted'], $result['rejected']]);

            return new RedirectResponse($request->getUri());
        }

        $flash = $flashBag?->get('tippspiel_bonus') ?? [];

        $questions = $this->bonus->questions($seasonId, (int) $user->id);

        foreach ($questions as &$question) {
            $question['until_label'] = null === $question['until'] ? '' : Date::parse('d.m.Y', (int) $question['until']);

            foreach ($question['own'] as &$answer) {
                $answer['at_label'] = Date::parse('d.m.Y, H:i', (int) $answer['submittedAt']);
            }

            unset($answer);
        }

        unset($question);

        $template->set('questions', $questions);
        $squad = $this->bonus->squad($seasonId);
        $clubOf = [];

        foreach ($squad as $clubId => $club) {
            foreach (array_keys($club['players']) as $playerId) {
                $clubOf[$playerId] = $clubId;
            }
        }

        $source = [] === $squad ? '' : $this->bonus->squadSource($seasonId);

        if ([] !== $squad) {
            $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/cgoittippspiel/bonus-player.js|static';
        }

        $template->set('squad', $squad);
        $template->set('club_of', $clubOf);
        $template->set('squad_source_url', '' === $source ? '' : $this->wikipedia->pageUrl($source));
        $template->set('players', [] === $squad ? $this->scorers->suggestions() : []);
        $template->set('clubs', $this->bonus->clubs($seasonId));
        $template->set('changed', $flash[0] ?? null);
        $template->set('rejected', $flash[1] ?? []);

        return $template->getResponse();
    }
}
