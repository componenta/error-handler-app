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
        $reporter = $container->findService(ErrorReporterInterface::class) ?? new ErrorReporter();

        $fallback = $container->findService(ConfigKey::HTTP_FALLBACK_GENERATOR, HttpErrorResponseGeneratorInterface::class);
        if ($fallback !== null) {
            $responseFactory = $container->findService(ResponseFactoryInterface::class);
            $self = new HttpErrorHandler(
                $fallback,
                $reporter,
                emergencyGenerator: $responseFactory === null ? null : new EmergencyHttpResponseGenerator($responseFactory),
            );
        } else {
            $self = $this->createDefaultHandler(
                $container,
                $container->findService(ConfigKey::HTTP_RENDERER, ErrorRendererInterface::class),
                $reporter,
            );
        }

        $generators = TypedService::ids(
            $container->config->array(ConfigKey::HTTP_GENERATORS, []),
            ConfigKey::HTTP_GENERATORS,
        );

        foreach ($generators as $entryId) {
            $self->addGenerator($container->service($entryId, HttpErrorResponseGeneratorInterface::class));
        }

        return $self;
    }

    private function createDefaultHandler(
        ContainerValue $container,
        ?ErrorRendererInterface $renderer,
        ErrorReporterInterface $reporter,
    ): HttpErrorHandler {
        $responseFactory = $container->findService(ResponseFactoryInterface::class)
            ?? throw new LogicException(sprintf(
                'HTTP error handling requires "%s" or a configured "%s". Install and register a PSR-17 integration package.',
                ResponseFactoryInterface::class,
                ConfigKey::HTTP_FALLBACK_GENERATOR,
            ));

        return HttpErrorHandler::createDefaults($responseFactory, $renderer, $reporter);
    }
}
