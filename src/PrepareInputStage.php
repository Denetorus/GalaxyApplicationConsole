<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use Galaxy\Application\Stages\PrepareInputStage as BasePrepareInputStage;
use Galaxy\Result\GResult;
use InvalidArgumentException;

final class PrepareInputStage extends BasePrepareInputStage
{

    protected function prepareInput(array $input, GResult $result): ?array
    {

        try {
            InputParser::validateInputTokens($input);
        } catch (InvalidArgumentException $error) {
            $result->addError(4, $error->getMessage(), consoleCode: 4);
            return null;
        }
        return $input;

    }

}