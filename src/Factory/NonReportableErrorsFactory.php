<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\Reporter\Policy\NonReportableErrors;

final readonly class NonReportableErrorsFactory
{
    public function __invoke(ContainerValue $container): NonReportableErrors
    {
        return new NonReportableErrors($container->config->array(ConfigKey::NON_REPORTABLE_ERRORS, []));
    }
}
