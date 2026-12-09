<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Mail;

use Cgoit\TippspielBundle\Twig\SiteNameExtension;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\PageModel;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Liest die Tippspiel-Einstellungen aus System > Einstellungen und löst die Seiten zu absoluten Links auf.
 */
class MailSettingsFactory
{
    private const array PAGES = ['tipping' => 'tippspielPageTipping', 'ranking' => 'tippspielPageRanking'];

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $urls,
        private readonly SiteNameExtension $site,
    ) {
    }

    public function create(): MailSettings
    {
        $this->framework->initialize();

        $hours = array_values(array_filter(array_map(intval(...), preg_split('/\D+/', (string) Config::get('tippspielReminderHours'), -1, PREG_SPLIT_NO_EMPTY) ?: []), static fn (int $h): bool => $h > 0));
        $time = (string) Config::get('tippspielRankingTime');

        $links = [];

        foreach (self::PAGES as $key => $setting) {
            $page = (int) Config::get($setting) > 0 ? PageModel::findById((int) Config::get($setting)) : null;
            $links[$key] = null === $page ? '' : $this->urls->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        return new MailSettings(
            (int) Config::get('tippspielNotificationReminder'),
            (int) Config::get('tippspielNotificationRanking'),
            [] === $hours ? [24] : $hours,
            'immediate' === Config::get('tippspielRankingMode'),
            1 === preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $time) ? $time : '08:00',
            $links,
            $this->site->siteName(),
            max(1, (int) Config::get('tippspielRankingPlaces') ?: 10),
            (int) Config::get('tippspielNotificationConfirmation'),
        );
    }
}
