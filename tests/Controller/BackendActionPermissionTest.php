<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Controller;

use Cgoit\TippspielBundle\Controller\ApproveMemberController;
use Cgoit\TippspielBundle\Controller\CopyBonusQuestionsController;
use Cgoit\TippspielBundle\Controller\ImportSeasonController;
use Cgoit\TippspielBundle\Controller\SendMailingController;
use Cgoit\TippspielBundle\Controller\SendRankingMailController;
use Cgoit\TippspielBundle\Controller\TopScorersController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class BackendActionPermissionTest extends TestCase
{
    /**
     * @param class-string $class
     */
    #[DataProvider('controllers')]
    public function testValidTokenWithoutModuleAccessIsDenied(string $class): void
    {
        // Ohne die übrigen Dienste: Die Prüfung muss greifen, bevor irgendetwas passiert
        $controller = new \ReflectionClass($class)->newInstanceWithoutConstructor();

        foreach ([
            'csrfTokenManager' => $this->createConfiguredStub(CsrfTokenManagerInterface::class, ['isTokenValid' => true]),
            'csrfTokenName' => 'contao_csrf_token',
            'security' => $this->createConfiguredStub(Security::class, ['isGranted' => false]),
        ] as $property => $value) {
            new \ReflectionProperty($class, $property)->setValue($controller, $value);
        }

        $this->expectException(AccessDeniedException::class);

        $controller(new Request(), 1);
    }

    /**
     * @return iterable<array{class-string}>
     */
    public static function controllers(): iterable
    {
        foreach ([ApproveMemberController::class, CopyBonusQuestionsController::class, ImportSeasonController::class, SendMailingController::class, SendRankingMailController::class, TopScorersController::class] as $class) {
            yield [$class];
        }
    }
}
