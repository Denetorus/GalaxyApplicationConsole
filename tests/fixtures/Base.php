<?php
declare(strict_types=1);
namespace NativeFixture;
use Galaxy\ApplicationConsole\Controller;
use Galaxy\ApplicationConsole\CommandInput;
use Galaxy\Result\GResult;
class Base extends Controller {

    public static array $created = [];
    public function __construct() {
        parent::__construct();
        self::$created[] = static::class;
    }

    public function actionDefault(CommandInput $input): GResult {
        return $this->result->replaceData(['arguments' => $input->getArguments(), 'tag' => $input->getOption('tag')]);
    }

}
