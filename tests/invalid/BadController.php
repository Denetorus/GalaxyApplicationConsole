<?php
declare(strict_types=1);
namespace InvalidFixture;
use Galaxy\ApplicationConsole\Controller;
use Galaxy\Result\GResult;
final class BadController extends Controller {
    public function actionOops(string $input): GResult {
        return $this->result;
    }
}
