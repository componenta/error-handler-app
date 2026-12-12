<?php

declare(strict_types=1);

namespace Componenta\Error\App\Tests\ErrorHandler;

use Componenta\Config\Config;
use Componenta\Config\ConfigKey as DependencyConfigKey;
use Componenta\Config\ContainerValue;
use Componenta\Config\Environment;
use Componenta\Config\Exception\InvalidContainerValueException;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\App\ConfigProvider;
use Componenta\Error\App\Factory\ErrorListenerProviderFactory;
use Componenta\Error\App\Factory\Psr3ErrorListenerFactory;
use Componenta\Error\Context\CliContext;
use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Listener\Psr3ErrorListener;
use Componenta\Error\Reporter\ErrorReporter;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final class Psr3ErrorListenerFactoryTest extends TestCase
{
    public function testApplicationRegistersFactoryButDoesNotEnableListenerByDefault(): void
    {
        $configuration = (new ConfigProvider())();
        self::assertSame(
            Psr3ErrorListenerFactory::class,
            $configuration[DependencyConfigKey::DEPENDENCIES][DependencyConfigKey::FACTORIES][Psr3ErrorListener::class],
        );
        self::assertNotContains(Psr3ErrorListener::class, $configuration[ConfigKey::ERROR_LISTENERS][Throwable::class]);
    }

    public function testExplicitServiceRegistrationUsesTheApplicationLogger(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('log')->willReturnCallback(
            static function (mixed $level, string|\Stringable $message, array $context): void {
                self::assertSame('error', $level);
                self::assertSame('ERR-app-logger', $context['error_id']);
                self::assertSame('cli', $context['transport']);
                self::assertArrayNotHasKey('exception', $context);
            },
        );
        $loggerContainer = $this->createMock(ContainerInterface::class);
        $loggerContainer->expects(self::once())->method('get')->with(LoggerInterface::class)->willReturn($logger);
        $config = new Config([ConfigKey::ERROR_LISTENERS => [Throwable::class => [Psr3ErrorListener::class]]], new Environment([]));
        $listener = (new Psr3ErrorListenerFactory())(new ContainerValue($loggerContainer, $config));

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturn(false);
        $container->method('get')->willReturnMap([
            [Psr3ErrorListener::class, $listener],
        ]);
        $provider = (new ErrorListenerProviderFactory())(new ContainerValue($container, $config));
        (new ErrorReporter($provider))->report(new ErrorOccurrence(new RuntimeException('private'), 'ERR-app-logger'), CliContext::fromArgv());
    }

    public function testInvalidLoggerServiceFailsAtConfigurationBoundary(): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn(new \stdClass());

        $this->expectException(InvalidContainerValueException::class);
        $this->expectExceptionMessage(LoggerInterface::class);
        (new Psr3ErrorListenerFactory())(new ContainerValue($container, new Config([], new Environment([]))));
    }
}
