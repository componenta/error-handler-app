<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\Http\HttpErrorResponseGenerator;
use Componenta\Error\Renderer\ErrorRendererInterface;
use LogicException;
use Psr\Http\Message\ResponseFactoryInterface;

final readonly class HttpErrorResponseGeneratorFactory
{
    public function __invoke(ContainerValue $container): HttpErrorResponseGenerator
    {
        $responseFactory = $container->findService(ResponseFactoryInterface::class)
            ?? throw new LogicException(sprintf(
                'HTTP error response generation requires "%s". Install and register a PSR-17 integration package.',
                ResponseFactoryInterface::class,
            ));

        $renderer = $container->findService(ConfigKey::HTTP_RENDERER, ErrorRendererInterface::class);

        return $renderer === null
            ? new HttpErrorResponseGenerator($responseFactory)
            : new HttpErrorResponseGenerator($responseFactory, $renderer);
    }
}
