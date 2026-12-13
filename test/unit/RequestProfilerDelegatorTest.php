<?php

declare(strict_types=1);

namespace WebwareTest\TraccioAsync;

use PhpDb\Adapter\Adapter;
use PhpDb\Adapter\AdapterInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Webware\TraccioAsync\Debug\RequestCollector;
use Webware\TraccioAsync\PhpDb\RequestProfiler;
use Webware\TraccioAsync\PhpDb\RequestProfilerDelegator;

#[CoversClass(RequestProfilerDelegator::class)]
#[CoversClass(RequestProfiler::class)]
final class RequestProfilerDelegatorTest extends TestCase
{
    #[Test]
    public function itInstallsTheRequestRoutingProfilerOnTheAdapter(): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter
            ->expects($this->once())
            ->method('setProfiler')
            ->with($this->isInstanceOf(RequestProfiler::class))
            ->willReturn($adapter);

        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn(new RequestCollector());

        $result = new RequestProfilerDelegator()(
            $container,
            AdapterInterface::class,
            static fn(): AdapterInterface => $adapter,
        );

        static::assertSame($adapter, $result);
    }
}
