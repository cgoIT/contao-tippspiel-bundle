<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Twig;

use Doctrine\DBAL\Connection;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Name der Seite aus der Startseite der Installation (Seitentitel, sonst Titel); anders als Einfügemarken auch ohne Seitenaufruf (Cron, Warteschlange) verfügbar.
 * Für Mail-Templates: {{ site_name() }}.
 */
class SiteNameExtension extends AbstractExtension
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('site_name', $this->siteName(...))];
    }

    public function siteName(): string
    {
        return (string) $this->db->fetchOne("SELECT COALESCE(NULLIF(pageTitle, ''), title) FROM tl_page WHERE type = 'root' AND fallback = '1' ORDER BY sorting LIMIT 1");
    }
}
