<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\EventListener;

use Cgoit\TippspielBundle\Member\RegistrationConfirmationService;
use Cgoit\TippspielBundle\Twig\SiteNameExtension;
use Contao\Config;
use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\MemberModel;
use Contao\StringUtil;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Registrierung mit Freischaltung (5e): neue Konten sind deaktiviert (Contao); nach der Bestätigung der E-Mail-Adresse werden sie hier als „wartet auf Freischaltung" markiert.
 */
class RegistrationListener
{
    public function __construct(
        private readonly RegistrationConfirmationService $confirmation,
        private readonly SiteNameExtension $site,
        private readonly RouterInterface $router,
        #[Autowire(service: 'contao.csrf.token_manager')]
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(param: 'contao.csrf_token_name')]
        private readonly string $csrfTokenName,
    ) {
    }

    /**
     * Contao aktiviert das Konto nach dem Klick auf den Bestätigungslink; die Freischaltung bleibt beim Admin.
     */
    #[AsHook('activateAccount')]
    public function markPending(MemberModel $member): void
    {
        [, $address] = StringUtil::splitFriendlyEmail((string) Config::get('adminEmail'));
        $this->confirmation->confirm((int) $member->id, (int) Config::get('tippspielNotificationAdminRegistration'), $address, $this->site->siteName());
    }

    /**
     * Das Symbol „Freischalten" gibt es nur bei wartenden Mitgliedern.
     */
    #[AsCallback('tl_member', 'list.operations.tippspielApprove.button')]
    public function approveButton(DataContainerOperation $operation): void
    {
        $record = $operation->getRecord();

        if (empty($record['tippspielPending'])) {
            $operation->hide();

            return;
        }

        $operation->setUrl($this->router->generate('cgoit_tippspiel_approve_member', [
            'id' => (int) $record['id'],
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));
    }
}
