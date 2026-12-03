<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

interface CommandParserInterface {
    public function parse(array $tokens): CommandInput;
}
