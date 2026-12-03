<?php
declare(strict_types=1);
namespace NativeFixture;
use Galaxy\Validation\Rule\ArrayStringRule;
use Galaxy\Validation\Rule\IntegerRule;
use Galaxy\ApplicationConsole\CommandInput;
use Galaxy\Result\GResult;
final class ProbeController extends Base {
    public function actionCheck(CommandInput $input): GResult {
        $this->requireOption($input, 'count', new IntegerRule(false));
        $this->validateOptionalOption($input, 'tag', new ArrayStringRule(), true);
        return $this->result;
    }
}
