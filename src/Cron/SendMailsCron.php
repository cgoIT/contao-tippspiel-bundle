<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Cron;

use Cgoit\TippspielBundle\Mail\MailService;
use Contao\Config;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Contao\Environment;
use Contao\StringUtil;

/**
 * Ohne Absenderadresse der Installation (Systemeinstellungen) wird nichts versendet.
 */
#[AsCronJob('*/10 * * * *')]
class SendMailsCron
{
    public function __construct(private readonly MailService $mails)
    {
    }

    public function __invoke(): void
    {
        [$name, $address] = StringUtil::splitFriendlyEmail((string) Config::get('adminEmail'));

        if ('' !== $address) {
            $this->mails->run($address, '' !== $name ? $name : (string) Environment::get('host'));
        }
    }
}
