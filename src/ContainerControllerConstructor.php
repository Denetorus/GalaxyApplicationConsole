<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

use LogicException;

use Galaxy\Application\GApp;

final class ContainerControllerConstructor implements ControllerConstructorInterface
{

    public function createController(string $controllerClass): Controller
    {
        $controller = GApp::container()->get($controllerClass);
        if (!$controller instanceof Controller) {
            throw new LogicException('Container returned an invalid Controller.');
        }
        return $controller;
    }

}