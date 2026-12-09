<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Controller;

use Cgoit\TippspielBundle\Mail\MailingService;
use Cgoit\TippspielBundle\Twig\SiteNameExtension;
use Contao\BackendUser;
use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\Message;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Backend-Aktion „Versenden“ an der Rundmail; die Rückfrage mit Empfängerzahl stellt die Schaltfläche (SeasonOperationListener).
 */
#[Route('/contao/tippspiel/rundmail/{id}/senden', name: 'cgoit_tippspiel_send_mailing', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class SendMailingController
{
    public function __construct(
        private readonly MailingService $mailings,
        private readonly SiteNameExtension $site,
        private readonly RouterInterface $router,
        private readonly ContaoFramework $framework,
        #[Autowire(service: 'contao.csrf.token_manager')]
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(param: 'contao.csrf_token_name')]
        private readonly string $csrfTokenName,
        private readonly Security $security,
    ) {
    }

    public function __invoke(Request $request, int $id): RedirectResponse
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($this->csrfTokenName, (string) $request->query->get('rt')))) {
            throw new BadRequestHttpException('Ungültiges Anfrage-Token.');
        }

        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'tippspiel_mailing')) {
            throw new AccessDeniedException('Keine Berechtigung für diese Aktion.');
        }

        $this->framework->initialize();
        $notification = (int) Config::get('tippspielNotificationMailing');

        if ($notification <= 0) {
            Message::addError('Keine Benachrichtigung für Rundmails eingestellt (System > Einstellungen > Tippspiel).');
        } else {
            $user = $this->framework->getAdapter(BackendUser::class)->getInstance();
            $result = $this->mailings->send($id, $notification, $this->site->siteName(), (string) $user->username);

            Message::addInfo(\sprintf('%d Mails übergeben, %d Fehler. Einzelheiten im Protokoll der Rundmail.', $result['sent'], $result['failed']));
        }

        return new RedirectResponse($this->router->generate('contao_backend', ['do' => 'tippspiel_mailing']));
    }
}
