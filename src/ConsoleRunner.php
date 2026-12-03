<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;

use Galaxy\Result\GResult;

final class ConsoleRunner
{

    public function __construct(
        private readonly ControllerScope $scope,
        private readonly ControllerConstructorInterface $constructor,
        private readonly ?CommandParserInterface $inputParser = null,
        private readonly bool $compactNames = false
    ) {
    }

    public function runCommand(array $argv): GResult
    {

        InputParser::validateInputTokens($argv);
        if ($argv === []) {
            return $this->createCommandErrorResult(4);
        }

        $prefixHelp = NameMatcher::normalizeName($argv[0]) === 'help';
        if ($prefixHelp && count($argv) !== 2) {
            return $this->createCommandErrorResult(4);
        }

        $target = $argv[$prefixHelp ? 1 : 0];
        $parts = explode('@', $target);
        if (count($parts) > 2 || !NameMatcher::isValidIdentifier($parts[1] ?? 'Default')) {
            return $this->createCommandErrorResult(4);
        }

        $segments = explode(':', $parts[0]);
        foreach ($segments as $segment) {
            if (!NameMatcher::isValidIdentifier($segment)) {
                return $this->createCommandErrorResult(4);
            }
        }

        try {
            $input = ($this->inputParser ?? new InputParser())->parse($prefixHelp ? [] : array_slice($argv, 1));
        }
        catch (InvalidArgumentException) {
            return $this->createCommandErrorResult(4);
        }

        $help = $prefixHelp;
        if ($input->hasOption('help')) {
            if ($input->getOption('help') !== true) {
                return $this->createCommandErrorResult(4);
            }

            $help = true;
        }

        $class = $this->scope->findControllerClass($segments);
        if ($class === null) {
            return $this->createCommandErrorResult(3);
        }

        $actions = $this->findControllerActions($class);
        $suffix = NameMatcher::findMatchingName(array_keys($actions), $parts[1] ?? 'Default');
        if ($suffix === null) {
            return $this->createCommandErrorResult(3);
        }

        if ($help) {
            return $this->buildCommandHelp($class, $suffix);
        }

        $controller = $this->constructor->createController($class->getName());
        if (get_class($controller) !== $class->getName()) {
            throw new LogicException('Constructor returned a different Controller.');
        }
        $controller->claimForExecution();
        return $actions[$suffix]->invoke($controller, $input);

    }

    private function findControllerActions(ReflectionClass $class): array
    {

        $actions = [];
        foreach ($class->getMethods() as $method) {

            if (!str_starts_with(NameMatcher::normalizeName($method->getName()), 'action')
                || strlen($method->getName()) === 6) {
                continue;
            }

            $parameters = $method->getParameters();
            $parameter = $parameters[0] ?? null;
            $type = $parameter?->getType();
            $return = $method->getReturnType();
            if (!$method->isPublic() || $method->isStatic() || $method->returnsReference() || count($parameters) !== 1
                || $parameter->isOptional() || $parameter->isVariadic() || $parameter->isPassedByReference()
                || !$type instanceof ReflectionNamedType || $type->allowsNull() || $type->getName() !== CommandInput::class
                || !$return instanceof ReflectionNamedType || $return->allowsNull() || $return->getName() !== GResult::class) {
                throw new LogicException('Invalid action declaration.');
            }

            $actions[substr($method->getName(), 6)] = $method;

        }
        NameMatcher::findMatchingName(array_keys($actions), '');
        return $actions;

    }

    private function buildCommandName(ReflectionClass $class, string $suffix): string
    {

        $relative = substr($class->getName(), strlen($this->scope->namespace) + 1, -strlen('Controller'));
        $name = str_replace('\\', ':', $relative);
        if ($this->compactNames) {
            return NameMatcher::normalizeName($name) . (NameMatcher::normalizeName($suffix) === 'default'
                ? ''
                : '@' . NameMatcher::normalizeName($suffix));
        }
        return $name . '@' . $suffix;

    }

    private function buildCommandHelp(ReflectionClass $class, string $suffix): GResult
    {
        $description = $class->getName()::describeAction($suffix);
        return (new GResult())->replaceData(['name' => $this->buildCommandName($class, $suffix),
                'description' => $description?->description ?? '', 'usage' => $description?->usage ?? '',
                'syntax' => '--key=value | --flag | -- (remaining positionals)']);
    }

    public function buildCommandCatalog(): GResult
    {

        $commands = [];
        foreach ($this->scope->listControllerClasses() as $class) {

            foreach ($this->findControllerActions($class) as $suffix => $method) {

                $description = $class->getName()::describeAction($suffix);
                $commands[] = [
                    'name' => $this->buildCommandName($class, $suffix),
                    'description' => $description?->description ?? '',
                    'isDefault' => NameMatcher::normalizeName($suffix) === 'default',
                ];

            }

        }

        usort($commands, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));
        return (new GResult())->replaceData(['commands' => $commands]);

    }

    private function createCommandErrorResult(int $code): GResult
    {
        $result = new GResult();
        $result->addError($code, $code === 3 ? 'Console handler not found.' : 'Invalid console syntax.', consoleCode: $code);
        return $result;
    }

}
