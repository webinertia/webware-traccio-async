<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Mezzio\Router\RouteCollectorInterface;
use Override;
use Tracy\IBarPanel;

/** @api */
final readonly class RoutesPanel implements IBarPanel
{
    public function __construct(
        private RouteCollectorInterface $routes,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        return Templates::render(
            name: 'routes.panel.phtml',
            data: ['data' => $this->routes],
        );
    }

    #[Override]
    public function getTab(): string
    {
        return Templates::render(
            name: 'routes.tab.phtml',
            data: [
                'data'  => $this->routes,
                'title' => 'routes',
            ],
        );
    }
}
