<?php

declare(strict_types=1);

namespace WebwareTestIntegration\TraccioAsync;

use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webware\TraccioAsync\ConfigProvider;

use function class_exists;
use function file_get_contents;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * Guards the wiring contract between composer.json and this package's namespace.
 *
 * Every component names its provider `ConfigProvider`, so this one does too. Two
 * providers share that short name in a consumer, which the call site resolves by
 * aliasing the imports. A rename that misses `extra.laminas.config-provider` points a
 * consumer's installer at a class that does not exist, and nothing else would notice.
 */
#[CoversClass(ConfigProvider::class)]
final class ConfigProviderWiringTest extends TestCase
{
    /**
     * @throws JsonException
     */
    #[Test]
    public function composerDeclaresTheProviderThisPackageShips(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/../../composer.json');

        /** @var array{extra: array{laminas: array{'config-provider': string}}} $composer */
        $composer = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);

        static::assertSame(
            ConfigProvider::class,
            $composer['extra']['laminas']['config-provider'],
        );
        static::assertTrue(class_exists(ConfigProvider::class));
    }
}
