<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;

use Galaxy\Routing\Adapter\AdapterInterface;
use Galaxy\Result\GResult;

final class ConsoleAdapter implements AdapterInterface
{

    private readonly ConsoleRunner $runner;
    private readonly string $routingPrefix;

    public function __construct(array $options = [])
    {

        $parser = $options['parser'];
        $parser = is_string($parser) ? new $parser() : $parser;
        $this->routingPrefix = $options['routingPrefix'] ?? 'console:';
        $this->runner = new ConsoleRunner(
            $options['scope'], new LazyConstructor($options['constructor']), $parser, $this->routingPrefix === '',
        );
        if ($options['observer'] !== null) {
            ($options['observer'])('ConsoleAdapter');
        }

    }

    public function dispatch(mixed $input): GResult
    {

        if (!is_array($input)) {
            throw new InvalidArgumentException('Expected argv.');
        }
        InputParser::validateInputTokens($input);
        if ($this->routingPrefix === '') {
            if (in_array($input, [[], ['list'], ['help'], ['--help']], true)) {
                $kind = in_array($input, [['help'], ['--help']], true) ? 'help' : 'list';
                return $this->runner->buildCommandCatalog()->setData('kind', $kind);
            }
            return $this->runner->runCommand($input);
        }

        $index = ($input[0] ?? null) === 'help' ? 1 : 0;
        if (!isset($input[$index]) || !str_starts_with($input[$index], $this->routingPrefix)) {
            throw new InvalidArgumentException('Expected configured console routing prefix.');
        }
        $input[$index] = substr($input[$index], strlen($this->routingPrefix));
        return $this->runner->runCommand($input);

    }

}
