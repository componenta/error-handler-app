<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\Listener\Psr3ErrorListener;
use Psr\Log\LoggerInterface;

/** Creates the opt-in listener from the application's explicitly supplied logger. */
final readonly class Psr3ErrorListenerFactory
{
    public function __invoke(ContainerValue $container): Psr3ErrorListener
    {
        return new Psr3ErrorListener(
            $container->service(LoggerInterface::class),
        );
    }
}
