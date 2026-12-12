<?php

declare(strict_types=1);

namespace Componenta\Error\App\Factory;

use Componenta\ClassFinder\ClassIteratorInterface;
use Componenta\Config\ContainerValue;
use Componenta\Error\App\ConfigKey;
use Componenta\Error\Event\Attribute\ListenTo;
use Componenta\Error\Event\ErrorListenerInterface;
use Componenta\Error\Event\Provider\ArrayErrorListenerProvider;
use Componenta\Error\Event\Provider\AttributeErrorListenerProvider;
use Componenta\Error\Event\Provider\CompositeErrorListenerProvider;
use InvalidArgumentException;
use Throwable;

/** Composes listener registrations and the application's existing discovery source. */
final readonly class ErrorListenerProviderFactory
{
    public function __invoke(ContainerValue $container): CompositeErrorListenerProvider
    {
        $providers = [
            new ArrayErrorListenerProvider($this->registrations($container)),
            new AttributeErrorListenerProvider(
                $this->classes($container),
                static fn (string $class): ErrorListenerInterface => $container->get($class),
            ),
        ];

        return new CompositeErrorListenerProvider($providers);
    }

    /** @return array<class-string<Throwable>, list<ErrorListenerInterface|array{listener: ErrorListenerInterface, priority: int}>> */
    private function registrations(ContainerValue $container): array
    {
        $result = [];
        foreach ($container->config->array(ConfigKey::ERROR_LISTENERS, []) as $type => $entries) {
            if (!is_string($type) || !is_a($type, Throwable::class, true)
                || !is_array($entries) || !array_is_list($entries)) {
                throw new InvalidArgumentException('Invalid error listener group.');
            }

            $result[$type] = [];
            foreach ($entries as $entry) {
                if (is_string($entry) && $entry !== '') {
                    $result[$type][] = $container->get($entry, ErrorListenerInterface::class);
                } elseif (is_array($entry) && isset($entry['listener'], $entry['priority'])
                    && is_string($entry['listener']) && $entry['listener'] !== '' && is_int($entry['priority'])) {
                    $result[$type][] = [
                        'listener' => $container->get($entry['listener'], ErrorListenerInterface::class),
                        'priority' => $entry['priority'],
                    ];
                } else {
                    throw new InvalidArgumentException('Invalid error listener service registration.');
                }
            }
        }

        return $result;
    }

    /** @return list<class-string<ErrorListenerInterface>> */
    private function classes(ContainerValue $container): array
    {
        $classes = $container->config->array(ConfigKey::ERROR_LISTENER_CLASSES, []);
        if (!array_is_list($classes)) {
            throw new InvalidArgumentException('Error listener classes must be a list.');
        }

        $result = [];
        foreach ($classes as $class) {
            if (!is_string($class) || !is_a($class, ErrorListenerInterface::class, true)) {
                throw new InvalidArgumentException('Expected an error listener class name.');
            }
            $result[] = $class;
        }

        if (!$container->config->bool(ConfigKey::DISCOVER_ERROR_LISTENERS, true)
            || !$container->has(ClassIteratorInterface::class)) {
            return $result;
        }

        // Reuse the application's class iterator (including its built map).
        // Never start a second filesystem scan or inspect classes during dispatch.
        $discovered = $container->get(ClassIteratorInterface::class);
        foreach ($discovered as $info) {
            if (!$info->isConcrete) {
                continue;
            }
            $reflection = $info->reflector;
            if ($reflection->getAttributes(ListenTo::class) === []) {
                continue;
            }
            $name = $reflection->getName();
            if (!is_a($name, ErrorListenerInterface::class, true) || $reflection->isAbstract()) {
                throw new InvalidArgumentException(sprintf('Attributed class "%s" must be a concrete error listener.', $name));
            }
            $result[] = $name;
        }

        return $result;
    }
}
