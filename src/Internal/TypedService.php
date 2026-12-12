<?php

declare(strict_types=1);

namespace Componenta\Error\App\Internal;

use LogicException;

/** @internal Validates configured service identifiers. */
final class TypedService
{
    /**
     * @param array<array-key, mixed> $ids
     * @return list<string>
     */
    public static function ids(array $ids, string $key): array
    {
        $result = [];
        foreach ($ids as $id) {
            if (!is_string($id) || $id === '') {
                throw new LogicException(sprintf('Configuration "%s" must contain non-empty service identifiers.', $key));
            }
            $result[] = $id;
        }

        return $result;
    }
}
