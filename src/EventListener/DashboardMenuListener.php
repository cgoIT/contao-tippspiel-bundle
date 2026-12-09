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

use Cgoit\TippspielBundle\Controller\Backend\DashboardController;
use Contao\CoreBundle\Event\MenuEvent;
use Knp\Menu\Util\MenuManipulator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

/**
 * Setzt die Startseite als ersten Eintrag in die Gruppe „Tippspiel“ der Backend-Navigation.
 */
#[AsEventListener]
class DashboardMenuListener
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function __invoke(MenuEvent $event): void
    {
        $category = 'mainMenu' === $event->getTree()->getName() ? $event->getTree()->getChild('tippspiel') : null;

        if (null === $category) {
            return;
        }

        $node = $event->getFactory()
            ->createItem('tippspiel-dashboard')
            ->setLabel('MOD.tippspiel_dashboard.0')
            ->setExtra('translation_domain', 'contao_modules')
            ->setUri($this->router->generate('cgoit_tippspiel_dashboard'))
            ->setLinkAttribute('class', 'navigation tippspiel_dashboard')
            ->setCurrent(DashboardController::class === $this->requestStack->getCurrentRequest()?->attributes->get('_controller'))
        ;

        $category->addChild($node);
        (new MenuManipulator())->moveToPosition($node, 0);
    }
}
