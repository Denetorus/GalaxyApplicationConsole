<?php
declare(strict_types=1);
namespace InvalidFixture;

use Throwable;
use Galaxy\ApplicationConsole\{Controller,CommandInput};
use Galaxy\Result\GResult;
final class ThrowController extends Controller {
    public static ?Throwable $failure = null;
    public function actionDefault(CommandInput $input): GResult {
        throw self::$failure;
    }
}
