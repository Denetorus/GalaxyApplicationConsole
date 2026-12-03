<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;

final class InputParser implements CommandParserInterface
{

    public function parse(array $tokens): CommandInput
    {

        self::validateInputTokens($tokens);
        $input = new CommandInput();
        $options = true;
        foreach ($tokens as $token) {

            if ($options && $token === '--') {
                $options = false;
                continue;
            }
            if ($options && str_starts_with($token, '--')) {

                $pair = explode('=', substr($token, 2), 2);
                $name = $pair[0];
                CommandInput::validateOptionName($name);
                $value = $pair[1] ?? true;
                if ($input->hasOption($name)) {
                    $old = $input->getOption($name);
                    $value = [...(is_array($old) ? $old : [$old]), $value];
                }
                $input->setOption($name, $value);

            } else {
                $input->setArgument(count($input->getArguments()), $token);
            }

        }
        return $input;

    }

    public static function validateInputTokens(array $tokens): void
    {

        if (!array_is_list($tokens)) {
            throw new InvalidArgumentException('Expected list of string arguments.');
        }
        foreach ($tokens as $token) {
            if (!is_string($token)) {
                throw new InvalidArgumentException('Expected list of string arguments.');
            }
        }

    }

}
