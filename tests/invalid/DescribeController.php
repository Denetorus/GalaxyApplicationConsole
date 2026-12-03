<?php
declare(strict_types=1);
namespace InvalidFixture;

use RuntimeException;
use Galaxy\ApplicationConsole\Controller;
use Galaxy\ApplicationConsole\CommandInput;
use Galaxy\ApplicationConsole\ActionDefinition;
use Galaxy\Result\GResult;
final class DescribeController extends Controller {

    public function actionDefault(CommandInput $input): GResult {
        return $this->result;
    }

    public static function describeAction(string $action): ?ActionDefinition {
        throw new RuntimeException('Describe fixture');
    }

}
