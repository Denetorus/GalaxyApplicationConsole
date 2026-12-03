<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use ReflectionReference;
use InvalidArgumentException;

final class Values
{

    public static function copy(mixed $value, array $active = []): mixed
    {

        if (!is_array($value)) {
            return $value;
        }

        $copy = [];
        foreach ($value as $key => $item) {

            $reference = ReflectionReference::fromArrayElement($value, $key);
            $next = $active;
            if ($reference !== null && is_array($item)) {
                $id = bin2hex($reference->getId());
                if (isset($active[$id])) {
                    throw new InvalidArgumentException('Cyclic parameter arrays are unsupported.');
                }

                $next[$id] = true;
            }

            $copy[$key] = self::copy($item, $next);

        }
        return $copy;

    }

}
