<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;

final class CommandInput
{

    private array $arguments = [];
    private array $options = [];

    public function __construct(array $arguments = [], array $options = [])
    {

        if (!array_is_list($arguments)) {
            throw new InvalidArgumentException('Arguments must be a list.');
        }

        $this->arguments = Values::copy($arguments);
        foreach ($options as $name => $value) {
            $this->setOption((string)$name, $value);
        }

    }

    public static function validateOptionName(string $name): void
    {
        if ($name === '' || $name[0] === '-' || preg_match('//u', $name) !== 1 || preg_match('/[\\s\\x00-\\x1F=]/u', $name)) {
            throw new InvalidArgumentException('Invalid option syntax.');
        }
    }

    public function getOptions(): array
    {
        $options = [];
        foreach ($this->options as $name => $value) {
            $options[substr($name, 1)] = Values::copy($value);
        }
        return $options;
    }

    public function getArguments(): array {
        return Values::copy($this->arguments);
    }

    public function hasArgument(int $index): bool {
        return array_key_exists($index, $this->arguments);
    }

    public function getArgument(int $index): mixed {
        return Values::copy($this->arguments[$index] ?? null);
    }

    public function setArgument(int $index, mixed $value): void
    {
        if ($index < 0 || $index > count($this->arguments)) {
            throw new InvalidArgumentException('Sparse argument index.');
        }
        $this->arguments[$index] = Values::copy($value);
    }

    public function hasOption(string $name): bool {
        self::validateOptionName($name);
        return array_key_exists(':' . $name, $this->options);
    }

    public function getOption(string $name): mixed {
        self::validateOptionName($name);
        return Values::copy($this->options[':' . $name] ?? null);
    }

    public function setOption(string $name, mixed $value): void {
        self::validateOptionName($name);
        $this->options[':' . $name] = Values::copy($value);
    }

    public function __clone(): void {
        $this->arguments = Values::copy($this->arguments);
        $this->options = Values::copy($this->options);
    }

}
