<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\App\Internal\TypedService;
use Componenta\Error\Handler\HttpErrorHandler;
use Componenta\Error\Http\EmergencyHttpResponseGenerator;
use Componenta\Error\Http\HttpErrorResponseGeneratorInterface;
use Componenta\Error\Renderer\ErrorRendererInterface;
use Componenta\Error\Reporter\ErrorReporter;
use Componenta\Error\Reporter\ErrorReporterInterface;
use LogicException;
use Psr\Http\Message\ResponseFactoryInterface;

final readonly class HttpErrorHandlerFactory
{
    public function __invoke(ContainerValue $container): HttpErrorHandler
    {
        $reporter = $container->find(ErrorReporterInterface::class) ?? new ErrorReporter();

        $self = $container->has(ConfigKey::HTTP_FALLBACK_GENERATOR)
            ? new HttpErrorHandler(
                $container->get(ConfigKey::HTTP_FALLBACK_GENERATOR, HttpErrorResponseGeneratorInterface::class),
                $reporter,
                emergencyGenerator: $container->has(ResponseFactoryInterface::class)
                    ? new EmergencyHttpResponseGenerator($container->get(ResponseFactoryInterface::class))
                    : null,
            )
            : $this->createDefaultHandler(
                $container,
                $container->find(ConfigKey::HTTP_RENDERER, type: ErrorRendererInterface::class),
                $reporter,
            );

        $generators = TypedService::ids(
            $container->config->array(ConfigKey::HTTP_GENERATORS, []),
            ConfigKey::HTTP_GENERATORS,
        );

        foreach ($generators as $entryId) {
            $self->addGenerator($container->get($entryId, HttpErrorResponseGeneratorInterface::class));
        }

        return $self;
    }

    private function createDefaultHandler(
        ContainerValue $container,
        ?ErrorRendererInterface $renderer,
        ErrorReporterInterface $reporter,
    ): HttpErrorHandler {
        if (!$container->has(ResponseFactoryInterface::class)) {
            throw new LogicException(sprintf(
                'HTTP error handling requires "%s" or a configured "%s". Install and register a PSR-17 integration package.',
                ResponseFactoryInterface::class,
                ConfigKey::HTTP_FALLBACK_GENERATOR,
            ));
        }

        return HttpErrorHandler::createDefaults(
            $container->get(ResponseFactoryInterface::class),
            $renderer,
            $reporter,
        );
    }
}
