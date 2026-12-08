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
use Cgoit\TippspielBundle\Mail\MailSettingsFactory;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;

/**
 * Ohne eingestellte Benachrichtigungen (System > Einstellungen > Tippspiel) wird nichts versendet.
 */
#[AsCronJob('*/10 * * * *')]
class SendMailsCron
{
    public function __construct(
        private readonly MailService $mails,
        private readonly MailSettingsFactory $settings,
    ) {
    }

    public function __invoke(): void
    {
        $this->mails->run($this->settings->create());
    }
}
