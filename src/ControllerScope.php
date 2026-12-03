<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;
use LogicException;
use DirectoryIterator;
use ReflectionClass;

final readonly class ControllerScope
{

    public string $directory;
    public string $namespace;
    public function __construct(string $directory, string $namespace)
    {

        $real = realpath($directory);
        if ($real === false || !is_dir($real)
            || self::normalizePathForComparison($real) !== self::normalizePathForComparison($directory)
            || is_link($directory)) {
            throw new InvalidArgumentException('Scope must be a canonical unlinked directory.');
        }

        $namespace = trim($namespace, '\\');
        foreach (explode('\\', $namespace) as $part) {
            if (!NameMatcher::isValidIdentifier($part)) {
                throw new InvalidArgumentException('Invalid scope namespace.');
            }
        }

        $this->directory = $real;
        $this->namespace = $namespace;

    }

    public static function normalizePathForComparison(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        return DIRECTORY_SEPARATOR === chr(92) ? strtolower($path) : $path;
    }

    public function resolveScopedPath(string $path): string
    {

        $real = realpath($path);
        if ($real === false || is_link($path)
            || self::normalizePathForComparison($real) !== self::normalizePathForComparison($path)
            || !str_starts_with(
                self::normalizePathForComparison($real),
                self::normalizePathForComparison($this->directory) . '/'
            )) {
            throw new LogicException('Linked or escaping Controller path.');
        }
        return $real;

    }

    public function listDirectoryEntries(string $directory, bool $directories): array
    {

        $entries = [];
        foreach (new DirectoryIterator($directory) as $item) {

            if ($item->isDot()) {
                continue;
            }
            if ($directories ? $item->isDir() : ($item->isFile()
                    && str_ends_with(
                        NameMatcher::normalizeName(
                            $item->getFilename()
                        ),
                        'controller.php'
                    ))) {

                $this->resolveScopedPath($item->getPathname());
                $name = $directories ? $item->getFilename() : substr($item->getFilename(), 0, -strlen('Controller.php'));
                if (!NameMatcher::isValidIdentifier($name)) {
                    throw new LogicException('Invalid Controller directory/file name.');
                }

                $entries[$name] = $item->getPathname();

            }

        }
        NameMatcher::findMatchingName(array_keys($entries), '');
        return $entries;

    }

    public function findControllerClass(array $segments): ?ReflectionClass
    {

        $directory = $this->directory;
        $namespace = $this->namespace;
        foreach ($segments as $index => $segment) {

            $last = $index === count($segments) - 1;
            $entries = $this->listDirectoryEntries($directory, !$last);
            $found = NameMatcher::findMatchingName(array_keys($entries), $segment);
            if ($found === null) {
                return null;
            }

            if ($last) {
                return $this->loadControllerClass(
                    $entries[$found],
                    $namespace . '\\' . pathinfo($entries[$found], PATHINFO_FILENAME)
                );
            }

            $directory = $entries[$found];
            $namespace .= '\\' . $found;

        }
        return null;

    }

    private function loadControllerClass(string $file, string $class): ReflectionClass
    {

        $file = $this->resolveScopedPath($file);
        require_once $file;
        if (!class_exists($class, false)) {
            throw new LogicException('Controller file declaration mismatch.');
        }

        $reflection = new ReflectionClass($class);
        if ($reflection->getName() !== $class || realpath($reflection->getFileName()) !== $file
            || !$reflection->isInstantiable() || !$reflection->isSubclassOf(Controller::class)) {
            throw new LogicException('Invalid Controller declaration/provenance.');
        }
        return $reflection;

    }

    public function listControllerClasses(): array {
        return $this->scanControllerDirectory($this->directory, $this->namespace);
    }

    private function scanControllerDirectory(string $directory, string $namespace): array
    {

        $classes = [];
        foreach ($this->listDirectoryEntries($directory, false) as $file) {
            $classes[] = $this->loadControllerClass($file, $namespace . '\\' . pathinfo($file, PATHINFO_FILENAME));
        }
        foreach ($this->listDirectoryEntries($directory, true) as $name => $path) {
            array_push($classes, ...$this->scanControllerDirectory($path, $namespace . '\\' . $name));
        }
        return $classes;

    }

}
