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

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Das mitgelieferte Standard-Styling ist an; wer ein eigenes Styling hat, schaltet es in den Einstellungen ab.
 * In den Templates: {% if tippspiel_styles() %}.
 */
class StylesExtension extends AbstractExtension
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('tippspiel_styles', $this->enabled(...))];
    }

    public function enabled(): bool
    {
        $this->framework->initialize();

        return !(bool) Config::get('tippspielStylesDisabled');
    }
}
