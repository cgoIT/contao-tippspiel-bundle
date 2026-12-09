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

use Cgoit\TippspielBundle\Bonus\TopScorerService;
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
 * Backend-Aktion „Torschützenkönig ermitteln“ in der Lösungsliste einer Spielerfrage.
 */
#[Route('/contao/tippspiel/bonusfrage/{id}/torschuetzen', name: 'cgoit_tippspiel_top_scorers', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'], methods: ['GET'])]
class TopScorersController
{
    public function __construct(
        private readonly TopScorerService $scorers,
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
        $result = $this->scorers->apply($id);

        if (null === $result) {
            Message::addError('Das ist keine Spielerfrage.');
        } else {
            Message::addConfirmation(\sprintf('Torschützenkönig: %s. Als Schreibweise zugeordnet: %s.', htmlspecialchars(implode(', ', $result['added'])) ?: 'nichts Neues', htmlspecialchars(implode(', ', $result['aliases'])) ?: 'keine'));

            if ([] !== $result['unmatched']) {
                Message::addInfo('Nicht zugeordnete Tipps (bei Bedarf als weitere Lösung eintragen): '.htmlspecialchars(implode(', ', $result['unmatched'])));
            }
        }

        return new RedirectResponse($this->router->generate('contao_backend', ['do' => 'tippspiel_season', 'table' => 'tl_tippspiel_bonus_solution', 'id' => $id]));
    }
}
