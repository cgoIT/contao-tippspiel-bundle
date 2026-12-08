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

use Cgoit\TippspielBundle\Mail\MailService;
use Cgoit\TippspielBundle\Mail\MailSettingsFactory;
use Cgoit\TippspielBundle\Prediction\ClubTrendService;
use Cgoit\TippspielBundle\Prediction\PredictionService;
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

        $template->set('fixtures', $fixtures);
        $template->set('changed', $flash[0] ?? null);
        $template->set('rejected', $flash[1] ?? []);
        $template->set('posted', $flash[2] ?? []);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }

    private function flashBag(Request $request): FlashBagInterface|null
    {
        $session = $request->getSession();

        return $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag() : null;
    }
}
