<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\ErrorId\RandomErrorIdGenerator;

final readonly class ErrorIdGeneratorFactory
{
    public function __invoke(ContainerValue $container): RandomErrorIdGenerator
    {
        return new RandomErrorIdGenerator();
    }
}
