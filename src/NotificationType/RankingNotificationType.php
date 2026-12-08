<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\NotificationType;

class RankingNotificationType extends AbstractTippspielNotificationType
{
    public const NAME = 'tippspiel_ranking';

    public function getName(): string
    {
        return self::NAME;
    }

    protected function textTokens(): array
    {
        return ['own_place', 'own_points', 'season_points', 'matchday_place', 'season_trend', 'ranking_top', 'matchday_top'];
    }

    protected function htmlTokens(): array
    {
        return ['ranking_top_html', 'matchday_top_html'];
    }
}
