<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\Handler\RenderingCliErrorHandler;
use Componenta\Error\Renderer\ErrorRendererInterface;
use Componenta\Error\Renderer\SafeCliRenderer;

final readonly class RenderingCliErrorHandlerFactory
{
    public function __invoke(ContainerValue $container): RenderingCliErrorHandler
    {
        $renderer = $container->findService(ConfigKey::CLI_RENDERER, ErrorRendererInterface::class)
            ?? new SafeCliRenderer();

        return new RenderingCliErrorHandler($renderer);
    }
}
