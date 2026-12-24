<?php

declare(strict_types=1);

namespace Componenta\Error\App\Tests\ErrorHandler;

use Componenta\Config\Config;
use Componenta\Config\ContainerValue;
use Componenta\Config\Environment;
use Componenta\Config\Exception\InvalidContainerValueException;
use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Event\ErrorEventInterface;
use Componenta\Error\Event\ErrorListener;
use Componenta\Error\Event\Provider\ArrayErrorListenerProvider;
use Componenta\Error\Event\ErrorListenerProviderInterface;
use Componenta\Error\App\Factory\ErrorReporterFactory;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use RuntimeException;

final class ReporterFactoryClockTest extends TestCase
{
    public function testFactoryUsesTheContainerClock(): void
    {
        $instant = new DateTimeImmutable('2026-02-03T04:05:06+00:00');
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::once())->method('now')->willReturn($instant);
        $seen = null;
        $listeners = new ArrayErrorListenerProvider([\Throwable::class => [ErrorListener::createFrom(
            static function (ErrorEventInterface $event) use (&$seen): void {
                $seen = $event->timestamp;
            },
        )]]);
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => in_array($id, [ErrorListenerProviderInterface::class, ClockInterface::class], true));
        $container->method('get')->willReturnMap([[ErrorListenerProviderInterface::class, $listeners], [ClockInterface::class, $clock]]);

        $reporter = (new ErrorReporterFactory())(new ContainerValue($container, new Config([], new Environment([]))));
        $reporter->report(new ErrorOccurrence(new RuntimeException(), 'ERR-test'), CliContext::fromArgv());
        self::assertSame($instant, $seen);
    }

    public function testFactoryProvidesUtcTimestampsWhenNoClockIsRegistered(): void
    {
        $timestamp = null;
        $listener = ErrorListener::createFrom(static function (ErrorEventInterface $event) use (&$timestamp): void {
            $timestamp = $event->timestamp;
        });
        $services = $this->createStub(ContainerInterface::class);
        $services->method('has')->willReturnCallback(static fn (string $id): bool => $id === ErrorListenerProviderInterface::class);
        $services->method('get')->willReturn(new ArrayErrorListenerProvider([\Throwable::class => [$listener]]));
        $container = new ContainerValue($services, new Config([], new Environment([])));

        $reporter = (new ErrorReporterFactory())($container);
        $reporter->report(new ErrorOccurrence(new RuntimeException(), 'ERR-utc'), CliContext::fromArgv());

        self::assertInstanceOf(DateTimeImmutable::class, $timestamp);
        self::assertSame('UTC', $timestamp->getTimezone()->getName());
    }

    public function testFactoryRejectsAnExplicitlyRegisteredNullClock(): void
    {
        $services = $this->createStub(ContainerInterface::class);
        $services->method('has')->willReturnCallback(static fn (string $id): bool => $id === ClockInterface::class);
        $services->method('get')->willReturn(null);
        $container = new ContainerValue($services, new Config([], new Environment([])));

        $this->expectException(InvalidContainerValueException::class);
        $this->expectExceptionMessage(ClockInterface::class);
        (new ErrorReporterFactory())($container);
    }
}
