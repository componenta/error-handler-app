<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\ErrorOccurrenceFactory;
use Componenta\Error\Handler\HttpErrorHandlerInterface;
use Componenta\Error\Http\EmergencyHttpResponseGenerator;
use Componenta\Error\Http\Middleware\ErrorHandlerMiddleware;
use LogicException;
use Psr\Http\Message\ResponseFactoryInterface;

final readonly class ErrorHandlerMiddlewareFactory
{
    public function __invoke(ContainerValue $container): ErrorHandlerMiddleware
    {
        $handler = $container->findService(HttpErrorHandlerInterface::class)
            ?? throw new LogicException(sprintf(
                'ErrorHandlerMiddleware requires "%s". Register Componenta\\Error\\App\\ConfigProvider or provide the handler explicitly.',
                HttpErrorHandlerInterface::class,
            ));

        $errorLevel = $container->config->int(ConfigKey::ERROR_LEVEL, E_ALL);
        $responseFactory = $container->findService(ResponseFactoryInterface::class);

        return new ErrorHandlerMiddleware(
            $handler,
            $errorLevel,
            $responseFactory === null ? null : new EmergencyHttpResponseGenerator($responseFactory),
            $container->findService(ErrorOccurrenceFactory::class) ?? new ErrorOccurrenceFactory(),
        );
    }
}
