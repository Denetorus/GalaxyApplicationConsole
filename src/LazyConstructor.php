<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

final class LazyConstructor implements ControllerConstructorInterface {

    private ?ControllerConstructorInterface $instance=null;
    public function __construct(private readonly ControllerConstructorInterface|string $source){
    }

    public function createController(string $controllerClass):Controller {
        if($this->instance===null){
            $this->instance=is_string($this->source)?new ($this->source)():$this->source;
        }
        return $this->instance->createController($controllerClass);
    }

}
