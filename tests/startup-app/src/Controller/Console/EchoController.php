<?php
declare(strict_types=1);
namespace App\Controller\Console;
use Galaxy\ApplicationConsole\{Controller,CommandInput};
use Galaxy\Result\GResult;
final class EchoController extends Controller {

    public function __construct(private string $marker='simple') {
        parent::__construct();
    }

    public function actionDefault(CommandInput $input): GResult {

        return $this->result->replaceData(
            [
                'marker'=>$this->marker,
                'arguments'=>$input->getArguments(),
                'parsed'=>$input->getOption(
                    'mark'
                )
            ]
        );

    }

}
