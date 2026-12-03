<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

interface ControllerConstructorInterface
{
    public function createController(string $controllerClass): Controller;
}
