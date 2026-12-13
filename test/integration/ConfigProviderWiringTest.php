<?php

declare(strict_types=1);

namespace WebwareTestIntegration\TraccioAsync;

use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Webware\TraccioAsync\ConfigProvider;

use function class_exists;
use function file_get_contents;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/**
 * Guards the wiring contract between composer.json and this package.
 *
 * A rename that misses `extra.laminas.config-provider` points a consumer's installer at
 * a class that does not exist, and nothing else would notice. The same goes for the
 * package staying independent of webware/traccio: a reintroduced dependency or a stray
 * reference to traccio's namespace would only surface on a host that does not install it.
 */
#[CoversClass(ConfigProvider::class)]
final class ConfigProviderWiringTest extends TestCase
{
    /** @throws JsonException */
    private static function composerJson(): string
    {
        return (string) file_get_contents(__DIR__ . '/../../composer.json');
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function composerDeclaresTheProviderThisPackageShips(): void
    {
        /** @var array{extra: array{laminas: array{'config-provider': string}}} $composer */
        $composer = json_decode(self::composerJson(), associative: true, flags: JSON_THROW_ON_ERROR);

        static::assertSame(
            ConfigProvider::class,
            $composer['extra']['laminas']['config-provider'],
        );
        static::assertTrue(class_exists(ConfigProvider::class));
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function composerDoesNotRequireTraccio(): void
    {
        /** @var array{require: array<string, string>} $composer */
        $composer = json_decode(self::composerJson(), associative: true, flags: JSON_THROW_ON_ERROR);

        static::assertArrayNotHasKey('webware/traccio', $composer['require']);
    }

    #[Test]
    public function noSourceFileUsesTracciosNamespace(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(__DIR__ . '/../../src'),
        );

        foreach ($files as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile() || 'php' !== $file->getExtension()) {
                continue;
            }

            static::assertStringNotContainsString(
                'Webware\\Traccio\\',
                (string) file_get_contents($file->getPathname()),
                $file->getPathname(),
            );
        }
    }
}
