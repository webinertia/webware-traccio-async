<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Override;
use Psr\Http\Message\ServerRequestInterface;
use Tracy\IBarPanel;

/** @api */
final readonly class RequestPanel implements IBarPanel
{
    public function __construct(
        private ServerRequestInterface $request,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        return Templates::render(
            name: 'request.panel.phtml',
            data: ['data' => $this->request],
        );
    }

    #[Override]
    public function getTab(): string
    {
        return Templates::render(
            name: 'request.tab.phtml',
            data: [
                'data'  => $this->request,
                'title' => 'request',
            ],
        );
    }
}
