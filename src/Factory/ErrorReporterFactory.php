<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\Clock\UtcClock;
use Componenta\Error\Event\ErrorListenerProviderInterface;
use Componenta\Error\Event\Provider\ArrayErrorListenerProvider;
use Componenta\Error\Reporter\ErrorReporter;
use Componenta\Error\Reporter\Policy\ErrorReportingPolicyInterface;
use Componenta\Error\Reporter\Policy\NonReportableErrors;
use Psr\Clock\ClockInterface;

final readonly class ErrorReporterFactory
{
    public function __invoke(ContainerValue $container): ErrorReporter
    {
        return new ErrorReporter(
            listeners: $container->findService(ErrorListenerProviderInterface::class) ?? new ArrayErrorListenerProvider(),
            policy: $container->findService(ErrorReportingPolicyInterface::class) ?? new NonReportableErrors(),
            clock: $container->findService(ClockInterface::class) ?? new UtcClock(),
        );
    }
}
