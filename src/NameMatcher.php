<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use LogicException;

final class NameMatcher
{

    public static function normalizeName(string $name): string {
        return strtr($name, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    }

    public static function findMatchingName(array $names, string $wanted): ?string
    {

        $map = [];
        foreach ($names as $name) {
            $key = self::normalizeName($name);
            if (array_key_exists($key, $map)) {
                throw new LogicException('Ambiguous Controller/action names.');
            }
            $map[$key] = $name;
        }
        return $map[self::normalizeName($wanted)] ?? null;

    }

    public static function isValidIdentifier(string $name): bool
    {

        return preg_match(
            '//u',
            $name
        ) === 1
        && preg_match(
            '/\\A[A-Za-z_\\x80-\\xff][A-Za-z_0-9\\x80-\\xff]*\\z/D',
            $name
        ) === 1;

    }

}
