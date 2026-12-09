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
 * Ersetzt die Module der Gruppe „Tippspiel“ in der Backend-Navigation durch die Verwaltungsseite und ergänzt in deren Listen die Brotkrumen.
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
        // In den Listen und Masken des Tippspiels führt der erste Brotkrumen-Eintrag zurück zur Übersicht
        if ('breadcrumbMenu' === $event->getTree()->getName()) {
            if (str_starts_with((string) $this->requestStack->getCurrentRequest()?->query->get('do'), 'tippspiel_')) {
                $crumb = $event->getFactory()->createItem('tippspiel_dashboard')->setLabel('MOD.tippspiel_dashboard.0')->setExtra('translation_domain', 'contao_modules')->setExtra('has_siblings', false)->setUri($this->router->generate('cgoit_tippspiel_dashboard'));
                $event->getTree()->addChild($crumb);
                (new MenuManipulator())->moveToFirstPosition($crumb);
            }

            return;
        }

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

        // Die Module sind über die Verwaltungsseite erreichbar und stehen nicht zusätzlich in der Navigation
        foreach (array_keys($category->getChildren()) as $name) {
            if (str_starts_with((string) $name, 'tippspiel_')) {
                $category->removeChild((string) $name);
            }
        }

        $category->addChild($node);
    }
}
