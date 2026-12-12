<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\ErrorId\ErrorIdGeneratorInterface;
use Componenta\Error\ErrorOccurrenceFactory;

final readonly class ErrorOccurrenceFactoryFactory
{
    public function __invoke(ContainerValue $container): ErrorOccurrenceFactory
    {
        return $container->has(ErrorIdGeneratorInterface::class)
            ? new ErrorOccurrenceFactory($container->get(ErrorIdGeneratorInterface::class))
            : new ErrorOccurrenceFactory();
    }
}
