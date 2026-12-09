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

use Cgoit\TippspielBundle\Mail\MailService;
use Cgoit\TippspielBundle\Mail\MailSettingsFactory;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\Message;
use Doctrine\DBAL\Connection;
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
 * Backend-Aktion „Ranglisten-Mail senden“ an der Saison: für den letzten gewerteten Spieltag, auch wenn dieser noch nicht vollständig beendet ist.
 * Wer die Mail für den Spieltag schon bekommen hat, bekommt sie nicht noch einmal.
 */
#[Route('/contao/tippspiel/saison/{id}/ranglisten-mail', name: 'cgoit_tippspiel_send_ranking_mail', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class SendRankingMailController
{
    public function __construct(
        private readonly MailService $mails,
        private readonly MailSettingsFactory $settings,
        private readonly Connection $db,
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

        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'tippspiel_season')) {
            throw new AccessDeniedException('Keine Berechtigung für diese Aktion.');
        }

        $this->framework->initialize();

        $season = $this->db->fetchAssociative('SELECT * FROM tl_tippspiel_season WHERE id = ?', [$id]);
        $matchday = (int) $this->db->fetchOne("SELECT MAX(matchday) FROM tl_tippspiel_fixture WHERE pid = ? AND status IN ('finished', 'live')", [$id]);

        $settings = $this->settings->create();

        if (false === $season || 0 === $matchday) {
            Message::addError('Die Saison hat noch keinen gewerteten Spieltag.');
        } elseif ($settings->rankingNotification <= 0) {
            Message::addError('Keine Benachrichtigung für die Ranglisten-Mail eingestellt (System > Einstellungen > Tippspiel).');
        } else {
            Message::addInfo(\sprintf('Ranglisten-Mail für den %d. Spieltag: %d Mails übergeben.', $matchday, $this->mails->sendRanking($season, $matchday, $settings)));
        }

        return new RedirectResponse($this->router->generate('contao_backend', ['do' => 'tippspiel_season']));
    }
}
