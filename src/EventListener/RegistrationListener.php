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

use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Registrierung mit Freischaltung (5e): neue Konten sind deaktiviert (Contao) und werden hier als „wartet auf Freischaltung" markiert.
 */
class RegistrationListener
{
    public function __construct(
        private readonly Connection $db,
        private readonly RouterInterface $router,
        #[Autowire(service: 'contao.csrf.token_manager')]
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(param: 'contao.csrf_token_name')]
        private readonly string $csrfTokenName,
    ) {
    }

    #[AsHook('createNewUser')]
    public function markPending(int $userId): void
    {
        $this->db->update('tl_member', ['tippspielPending' => 1], ['id' => $userId]);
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
