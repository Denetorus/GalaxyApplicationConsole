<?php
declare(strict_types=1);
namespace NativeFixture;
use Galaxy\ApplicationConsole\Controller;
use Galaxy\ApplicationConsole\CommandInput;
use Galaxy\Result\GResult;
final class OnlyIndexController extends Controller {
    public function actionIndex(CommandInput $input): GResult {
        return $this->result;
    }
}
