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

use Cgoit\TippspielBundle\Fixture\LiveScoreProvider;
use Cgoit\TippspielBundle\Mail\MailService;
use Cgoit\TippspielBundle\Mail\MailSettingsFactory;
use Cgoit\TippspielBundle\Prediction\ClubTrendService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
use Cgoit\TippspielBundle\Ranking\MatchdayRankingService;
use Cgoit\TippspielBundle\Ranking\SeasonRules;
use Cgoit\TippspielBundle\Scoring\PredictionAccuracy;
use Cgoit\TippspielBundle\Scoring\ScoreCalculator;
use Cgoit\TippspielBundle\Scoring\Scoreline;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FrontendUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

/**
 * Tippabgabe: Spieltagsansicht mit Eingabefeldern für die noch offenen Spiele des angemeldeten Mitglieds.
 */
#[AsContentElement(category: 'tippspiel')]
class TippspielPredictionsController extends AbstractContentElementController
{
    public function __construct(
        private readonly PredictionService $predictions,
        private readonly ClubTrendService $trends,
        private readonly MailService $mails,
        private readonly MailSettingsFactory $mailSettings,
        private readonly ScoreCalculator $calculator,
        private readonly LiveScoreProvider $liveScores,
        private readonly MatchdayRankingService $matchdayRanking,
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
            $matchday = $this->predictions->currentMatchday((int) $season['id']);
        }

        if ($request->isMethod('POST') && \is_array($request->request->all('tip'))) {
            $result = $this->predictions->save($season, (int) $user->id, $request->request->all('tip'));

            if ($result->saved + $result->deleted > 0) {
                $this->mails->confirmTips($season, $matchday, (int) $user->id, $this->mailSettings->create());
            }

            $this->flashBag($request)?->set('tippspiel_saved', [$result->saved + $result->deleted, $result->rejected, $request->request->all('tip')]);

            return new RedirectResponse($request->getUri());
        }

        $flash = $this->flashBag($request)?->get('tippspiel_saved') ?? [];
        $index = array_search($matchday, $matchdays, true);

        $template->set('season', $season);
        $template->set('matchday', $matchday);
        $template->set('previous', false !== $index && isset($matchdays[$index - 1]) ? $matchdays[$index - 1] : null);
        $template->set('next', false !== $index && isset($matchdays[$index + 1]) ? $matchdays[$index + 1] : null);

        $trends = $this->trends->forMatchday($season, $matchday);

        $fixtures = array_map(
            static fn (array $f): array => $f + ['homeTrend' => $trends[(int) $f['homeClub']] ?? null, 'awayTrend' => $trends[(int) $f['awayClub']] ?? null],
            $this->predictions->fixtures($season, $matchday, (int) $user->id),
        );

        $fixtures = $this->withPoints($season, $fixtures);
        $given = array_filter(array_column($fixtures, 'points'), static fn ($p): bool => null !== $p);

        $template->set('fixtures', $fixtures);
        $template->set('points_sum', [] === $given ? null : array_sum($given));
        $template->set('summary', $this->summary($season, $matchday, $fixtures, (int) $user->id));
        $template->set('changed', $flash[0] ?? null);
        $template->set('rejected', $flash[1] ?? []);
        $template->set('posted', $flash[2] ?? []);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }

    /**
     * Spielstand (Endergebnis oder live) und daraus die Punkte des eigenen Tipps; ohne Tipp 0 Punkte, solange ein Stand vorliegt.
     *
     * @param array<string, mixed>       $season
     * @param list<array<string, mixed>> $fixtures
     *
     * @return list<array<string, mixed>>
     */
    private function withPoints(array $season, array $fixtures): array
    {
        $rules = SeasonRules::scoring($season);

        foreach ($fixtures as &$f) {
            $live = 'live' === $f['status'];

            $result = match (true) {
                'finished' === $f['status'] && null !== $f['finalHome'] && null !== $f['finalAway'] => new Scoreline((int) $f['finalHome'], (int) $f['finalAway']),
                $live => $this->liveScores->score((int) $f['id']),
                default => null,
            };

            $f['isLive'] = $live;
            $f['scoreHome'] = $result?->home;
            $f['scoreAway'] = $result?->away;
            $f['points'] = null;
            $f['exact'] = false;

            if (null !== $result) {
                $score = null === $f['tipHome'] ? null : $this->calculator->calculate($result, new Scoreline((int) $f['tipHome'], (int) $f['tipAway']), $rules);

                $f['points'] = null === $score ? 0 : $score->points;
                $f['exact'] = PredictionAccuracy::Exact === $score?->accuracy;
            }
        }

        return $fixtures;
    }

    /**
     * Platz und Punkte (mit Spieltagsbonus) des Tippers, sobald alle Spiele des Spieltags beendet sind.
     *
     * @param array<string, mixed>       $season
     * @param list<array<string, mixed>> $fixtures
     *
     * @return array{points: int, place: int|null}|null
     */
    private function summary(array $season, int $matchday, array $fixtures, int $memberId): array|null
    {
        if ([] === $fixtures || [] !== array_filter($fixtures, static fn (array $f): bool => 'finished' !== $f['status'])) {
            return null;
        }

        foreach ($this->matchdayRanking->build($season, $matchday, $memberId)['rows'] as $row) {
            if ($row['own']) {
                return ['points' => (int) $row['points'], 'place' => $row['place']];
            }
        }

        return null;
    }

    private function flashBag(Request $request): FlashBagInterface|null
    {
        $session = $request->getSession();

        return $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag() : null;
    }
}
