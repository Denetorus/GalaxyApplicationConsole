<?php
declare(strict_types=1);

namespace App\Controller\Console;

use Galaxy\ApplicationConsole\Controller;
use Galaxy\ApplicationConsole\CommandInput;
use Galaxy\Result\GResult;

final class HelloController extends Controller
{
    public function actionDefault(CommandInput $input): GResult
    {
        $result = new GResult();
        $result->setData('greeting', 'Hello');

        return $result;
    }
}
