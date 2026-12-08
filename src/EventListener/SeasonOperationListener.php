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

use Cgoit\TippspielBundle\Mail\MailingService;
use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class SeasonOperationListener
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly MailingService $mailings,
        private readonly RequestStack $requestStack,
        #[Autowire(service: 'contao.csrf.token_manager')]
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        #[Autowire(param: 'contao.csrf_token_name')]
        private readonly string $csrfTokenName,
    ) {
    }

    #[AsCallback('tl_tippspiel_season', 'list.operations.importFixtures.button')]
    public function importFixtures(DataContainerOperation $operation): void
    {
        $this->setImportUrl($operation, (int) $operation->getRecord()['id']);
    }

    /**
     * In den Listen der Spiele und Vereine einer Saison ist die Saison das Elternelement; ihre ID steht in der Adresse.
     */
    #[AsCallback('tl_tippspiel_fixture', 'list.global_operations.importFixtures.button')]
    #[AsCallback('tl_tippspiel_season_club', 'list.global_operations.importFixtures.button')]
    public function importFixturesOfSeason(DataContainerOperation $operation): void
    {
        $this->setImportUrl($operation, (int) $this->requestStack->getCurrentRequest()?->query->get('id'));
    }

    #[AsCallback('tl_tippspiel_season', 'list.operations.sendRanking.button')]
    public function sendRanking(DataContainerOperation $operation): void
    {
        $operation->setUrl($this->router->generate('cgoit_tippspiel_send_ranking_mail', [
            'id' => (int) $operation->getRecord()['id'],
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));

        $operation['attributes']->set('onclick', "return confirm('Ranglisten-Mail für den letzten gewerteten Spieltag jetzt an alle Empfänger senden, die sie noch nicht bekommen haben?')");
    }

    #[AsCallback('tl_tippspiel_mailing', 'list.operations.send.button')]
    public function sendMailing(DataContainerOperation $operation): void
    {
        $record = $operation->getRecord();

        if ((int) $record['sentAt'] > 0) {
            $operation->hide();

            return;
        }

        $count = \count($this->mailings->recipients((string) $record['circle'])['recipients']);

        $operation->setUrl($this->router->generate('cgoit_tippspiel_send_mailing', [
            'id' => (int) $record['id'],
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));

        $operation['attributes']->set('onclick', \sprintf("return confirm('Rundmail an %d Empfänger senden? Das lässt sich nicht zurücknehmen.')", $count));
    }

    private function setImportUrl(DataContainerOperation $operation, int $seasonId): void
    {
        $operation->setUrl($this->router->generate('cgoit_tippspiel_import_season', [
            'id' => $seasonId,
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));
    }

    #[AsCallback('tl_tippspiel_bonus_solution', 'list.global_operations.topScorers.button')]
    public function topScorers(DataContainerOperation $operation): void
    {
        $operation->setUrl($this->router->generate('cgoit_tippspiel_top_scorers', [
            'id' => (int) $this->requestStack->getCurrentRequest()?->query->get('id'),
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));
    }

    #[AsCallback('tl_tippspiel_bonus_question', 'list.global_operations.copyPrevious.button')]
    public function copyBonusQuestions(DataContainerOperation $operation): void
    {
        $operation->setUrl($this->router->generate('cgoit_tippspiel_copy_bonus', [
            'id' => (int) $this->requestStack->getCurrentRequest()?->query->get('id'),
            'rt' => $this->csrfTokenManager->getToken($this->csrfTokenName)->getValue(),
        ]));
    }
}
