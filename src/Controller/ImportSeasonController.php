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

use Cgoit\TippspielBundle\DataSource\DataSourceException;
use Cgoit\TippspielBundle\DataSource\SeasonImporter;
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
 * Backend-Aktion „Spielplan importieren“ an der Saison. Liegt unter /contao und erfordert daher eine Backend-Anmeldung.
 */
#[Route('/contao/tippspiel/saison/{id}/import', name: 'cgoit_tippspiel_import_season', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class ImportSeasonController
{
    public function __construct(
        private readonly SeasonImporter $importer,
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
        // Die Aktion verändert Daten, daher wie die Operationen von Contao nur mit gültigem Anfrage-Token
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken($this->csrfTokenName, (string) $request->query->get('rt')))) {
            throw new BadRequestHttpException('Ungültiges Anfrage-Token.');
        }

        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'tippspiel_season')) {
            throw new AccessDeniedException('Keine Berechtigung für diese Aktion.');
        }

        $this->framework->initialize();

        try {
            $report = $this->importer->import($id);

            Message::addConfirmation(\sprintf(
                'Spielplan abgeglichen: %d Vereine, %d neue und %d geänderte Spiele, %d Tore geschrieben.',
                $report->clubsCreated + $report->clubsUpdated,
                $report->fixturesCreated,
                $report->fixturesUpdated,
                $report->goalsWritten,
            ));
        } catch (DataSourceException $e) {
            Message::addError($e->getMessage());
        }

        return new RedirectResponse($this->router->generate('contao_backend', ['do' => 'tippspiel_season']));
    }
}
