<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\Handler\CliErrorHandler;
use Componenta\Error\Handler\CliErrorHandlerInterface;
use Componenta\Error\Renderer\ErrorRendererInterface;
use Componenta\Error\Reporter\ErrorReporter;
use Componenta\Error\Reporter\ErrorReporterInterface;

final readonly class CliErrorHandlerFactory
{
    public function __invoke(ContainerValue $container): CliErrorHandler
    {
        $reporter = $container->find(ErrorReporterInterface::class) ?? new ErrorReporter();

        if ($container->has(ConfigKey::CLI_FALLBACK_HANDLER)) {
            return new CliErrorHandler(
                $container->get(ConfigKey::CLI_FALLBACK_HANDLER, CliErrorHandlerInterface::class),
                $reporter,
            );
        }

        $renderer = $container->find(ConfigKey::CLI_RENDERER, type: ErrorRendererInterface::class);

        return CliErrorHandler::createDefaults($renderer, $reporter);
    }
}
