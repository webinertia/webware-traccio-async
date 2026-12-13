<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\TraccioAsync\Debug\RequestPanel;

use function str_contains;

#[CoversClass(RequestPanel::class)]
final class RequestPanelTest extends TestCase
{
    private static function panel(): RequestPanel
    {
        return new RequestPanel(
            request: new ServerRequest(
                serverParams: [
                    'REQUEST_METHOD' => 'GET',
                    'REQUEST_URI'    => '/db',
                ],
            ),
        );
    }

    #[Test]
    public function thePanelCarriesTheRenderedRequestDump(): void
    {
        $panel = self::panel()->getPanel();

        // Dumper::dump() writes to STDOUT under the cli SAPI this server runs on, so the
        // panel must render through toHtml() or it arrives empty.
        static::assertTrue(str_contains($panel, 'data-tracy-dump'));
        static::assertStringContainsString('ServerRequest', $panel);
    }

    #[Test]
    public function theTabIsTracciosRequestTab(): void
    {
        static::assertStringContainsString('tracy-label', self::panel()->getTab());
        static::assertStringContainsString('request', self::panel()->getTab());
    }
}
