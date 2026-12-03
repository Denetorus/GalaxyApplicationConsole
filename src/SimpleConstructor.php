<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

final class SimpleConstructor implements ControllerConstructorInterface {
    public function createController(string $controllerClass):Controller{
        return new $controllerClass();
    }
}
