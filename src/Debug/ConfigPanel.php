<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Override;
use Tracy\IBarPanel;

/** @api */
final readonly class ConfigPanel implements IBarPanel
{
    /** @param array<mixed> $config */
    public function __construct(
        private array $config,
    ) {}

    #[Override]
    public function getPanel(): string
    {
        return Templates::render(
            name: 'config.panel.phtml',
            data: ['data' => $this->config],
        );
    }

    #[Override]
    public function getTab(): string
    {
        return Templates::render(
            name: 'config.tab.phtml',
            data: [
                'data'  => $this->config,
                'title' => 'config',
            ],
        );
    }
}
