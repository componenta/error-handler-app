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
        if (!$container->has(HttpErrorHandlerInterface::class)) {
            throw new LogicException(sprintf(
                'ErrorHandlerMiddleware requires "%s". Register Componenta\\Error\\App\\ConfigProvider or provide the handler explicitly.',
                HttpErrorHandlerInterface::class,
            ));
        }

        $handler = $container->get(HttpErrorHandlerInterface::class);

        $errorLevel = $container->config->int(ConfigKey::ERROR_LEVEL, E_ALL);

        return new ErrorHandlerMiddleware(
            $handler,
            $errorLevel,
            $container->has(ResponseFactoryInterface::class)
                ? new EmergencyHttpResponseGenerator($container->get(ResponseFactoryInterface::class))
                : null,
            $container->find(ErrorOccurrenceFactory::class) ?? new ErrorOccurrenceFactory(),
        );
    }
}
