<?php

declare(strict_types=1);

namespace Webware\TraccioAsync\Debug;

use ReflectionClass;
use ReflectionException;
use stdClass;
use Tracy\Bar;
use Tracy\Helpers;
use Tracy\IBarPanel;

use function dirname;
use function extract;
use function ob_get_clean;
use function ob_start;

/**
 * Produces what Tracy's loader puts in the page, without Tracy's request cycle.
 *
 * Tracy renders its bar from a shutdown handler into PHP's output stream. A server
 * that emits a PSR-7 response never reaches that stream, so this renders the same
 * loader pair here: Tracy's own bar template, its panels template, and the
 * `Tracy.Debug.init(...)` call that consumes both, with the assets served from a
 * static route.
 *
 * @api
 */
final readonly class BarRenderer
{
    private const string ASSETS_PATH = '/_traccio/assets.js';

    public function __construct(
        private string $requestId,
    ) {}

    /**
     * @param list<IBarPanel> $panels
     *
     * @throws ReflectionException
     */
    public function render(array $panels): string
    {
        if ([] === $panels) {
            return '';
        }

        $content = $this->content(
            panels: $panels,
        );

        return (
            '<script src="'
                . self::ASSETS_PATH
                . '" data-id="'
                . $this->requestId
                . '"></script>'
                . '<script>Tracy.Debug.init('
                . Helpers::jsonEncode($content, true)
                . ');</script>'
        );
    }

    /**
     * @param list<IBarPanel> $panels
     *
     * @throws ReflectionException
     */
    private function content(array $panels): string
    {
        $normalised = [];

        foreach ($panels as $index => $panel) {
            $entry        = new stdClass();
            $entry->id    = "traccio-{$index}";
            $entry->tab   = (string) $panel->getTab();
            $entry->panel = (string) $panel->getPanel();
            $normalised[] = $entry;
        }

        $bar = $this->partial(
            template: 'bar.phtml',
            panels  : $normalised,
        );
        $panels = $this->partial(
            template: 'panels.phtml',
            panels  : $normalised,
        );

        return "<div id=tracy-debug-bar>{$bar}</div>{$panels}";
    }

    /**
     * Renders one of Tracy's own templates.
     *
     * The templates read `$type` and `$panels` from the scope doing the `require`,
     * so the two are introduced there rather than assigned as locals this method
     * would then appear not to use.
     *
     * @param list<stdClass> $panels
     *
     * @throws ReflectionException
     */
    private function partial(string $template, array $panels): string
    {
        $source = new ReflectionClass(Bar::class)->getFileName();
        $root   = false === $source ? '' : dirname($source);
        $file   = "{$root}/dist/{$template}";

        extract(['type' => 'main', 'panels' => $panels]);

        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
