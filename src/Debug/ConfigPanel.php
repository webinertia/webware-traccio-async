<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use Override;
use Tracy\Debugger;
use Tracy\IBarPanel;

use function array_key_exists;
use function is_array;

/**
 * Dumps the application config, with Tracy's own mode spelled out.
 *
 * Tracy's mode constants read backwards: `Development` is `false` and `Production` is
 * `true`, because the value is assigned to `Debugger::$productionMode`. A dumped
 * `enable => false` therefore looks like a disabled debugger when it means the
 * opposite, so the panel states both the configured and the resolved mode.
 *
 * @api
 */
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
            data: [
                'data'  => $this->config,
                'tracy' => $this->tracy(),
            ],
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

    private function configured(mixed $section): string
    {
        if (! is_array($section)) {
            return 'no Debugger entry in the config';
        }

        if (! array_key_exists(
            key  : 'enable',
            array: $section,
        )) {
            return 'not set';
        }

        return match ($section['enable']) {
            false   => 'Debugger::Development (false)',
            true    => 'Debugger::Production (true)',
            default => 'Debugger::Detect (null)',
        };
    }

    /** @return array{configured: string, resolved: string, enabled: string} */
    private function tracy(): array
    {
        /** @var mixed $section */
        $section = $this->config[Debugger::class] ?? null;

        return [
            'configured' => $this->configured($section),
            'resolved'   => match (Debugger::$productionMode) {
                null  => 'unresolved, Debugger::enable() was not called',
                true  => 'production',
                false => 'development',
            },
            'enabled'    => Debugger::isEnabled() ? 'yes' : 'no',
        ];
    }
}
