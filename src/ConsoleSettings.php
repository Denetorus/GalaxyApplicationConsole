<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

use InvalidArgumentException;
use Galaxy\Application\ApplicationValidator;
final class ConsoleSettings {

    public static function resolveControllerScope(mixed $value):ControllerScope {

        if($value instanceof ControllerScope){
            return $value;
        }
        if(!is_array($value)){
            throw new InvalidArgumentException('Expected ControllerScope or scope table.');
        }
        ApplicationValidator::keys($value,['directory','namespace']);
        if(!isset($value['directory'],$value['namespace'])||!is_string($value['directory'])||!is_string($value['namespace'])){
            throw new InvalidArgumentException('Invalid scope table.');
        }

        $dir=str_replace(chr(92),'/',$value['directory']);
        if($dir===''||str_starts_with($dir,'/')||str_contains($dir,':')||str_contains($dir,chr(0))){
            throw new InvalidArgumentException('Scope directory must be root-relative.');
        }
        foreach(explode('/',$dir) as $part){
            if($part===''||$part==='.'||$part==='..'){
                throw new InvalidArgumentException('Invalid scope path segment.');
            }
        }
        return new ControllerScope(APP_ROOT.'/'.$dir,$value['namespace']);

    }

}
