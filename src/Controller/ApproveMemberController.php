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

use Cgoit\TippspielBundle\Member\MemberApprovalService;
use Cgoit\TippspielBundle\Twig\SiteNameExtension;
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
 * Backend-Aktion „Freischalten“ in der Mitgliederliste.
 */
#[Route('/contao/tippspiel/mitglied/{id}/freischalten', name: 'cgoit_tippspiel_approve_member', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class ApproveMemberController
{
    public function __construct(
        private readonly MemberApprovalService $approval,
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

        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'member')) {
            throw new AccessDeniedException('Keine Berechtigung für diese Aktion.');
        }

        $this->framework->initialize();
        $result = $this->approval->approve($id, (int) Config::get('tippspielNotificationApproved'), $this->site->siteName());

        match ($result) {
            'approved' => Message::addConfirmation('Das Mitglied wurde freigeschaltet und per E-Mail benachrichtigt.'),
            'approved_no_mail' => Message::addInfo('Das Mitglied wurde freigeschaltet, die E-Mail konnte nicht verschickt werden.'),
            default => Message::addError('Das Mitglied wartet nicht auf Freischaltung.'),
        };

        return new RedirectResponse($this->router->generate('contao_backend', ['do' => 'member']));
    }
}
