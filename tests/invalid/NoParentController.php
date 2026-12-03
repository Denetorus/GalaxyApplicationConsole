<?php
declare(strict_types=1);
namespace InvalidFixture;
use Galaxy\ApplicationConsole\{Controller,CommandInput};
use Galaxy\Result\GResult;
final class NoParentController extends Controller {
    public function __construct() {
    }

    public function actionDefault(CommandInput $input): GResult {
        return new GResult();
    }
}
