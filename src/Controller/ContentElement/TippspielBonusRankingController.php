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
use Contao\Date;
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
        $selected = \in_array($selected, $ids, true) ? $selected : 0;

        $questions = $overview['questions'];

        foreach ($questions as &$question) {
            $question['ends_date'] = $question['ends'] ? Date::parse('d.m.Y', (int) $question['ends']) : '';
            $question['ends_time'] = $question['ends'] ? Date::parse('H:i', (int) $question['ends']) : '';

            $question['tips_date'] = $question['tipsUntil'] ? Date::parse('d.m.Y', (int) $question['tipsUntil']) : '';
            $question['tips_time'] = $question['tipsUntil'] ? Date::parse('H:i', (int) $question['tipsUntil']) : '';

            foreach ($question['entries'] as &$entry) {
                $entry['at_label'] = Date::parse('d.m.Y, H:i', (int) $entry['at']);
                $entry['at_short'] = Date::parse('d.m.y', (int) $entry['at']);
            }

            unset($entry);
        }

        unset($question);

        // Plätze mit Gleichstand: gleiche Punkte, gleicher Platz
        $ranking = $overview['ranking'];
        $place = 0;

        foreach ($ranking as $i => &$row) {
            $place = 0 < $i && $row['points'] === $ranking[$i - 1]['points'] ? $place : $i + 1;
            $row['place'] = $place;
        }

        unset($row);

        $template->set('questions', $questions);
        $template->set('ranking', $ranking);
        $template->set('selected', $selected);
        $template->set('own_id', (int) $user->id);
        $template->set('base_url', strtok($request->getUri(), '?'));

        return $template->getResponse();
    }
}
