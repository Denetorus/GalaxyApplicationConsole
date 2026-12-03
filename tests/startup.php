<?php
declare(strict_types=1);

use Galaxy\Routing\Input\InputParserInterface;
use Galaxy\Routing\Input\CliInputParser;
use Galaxy\Result\GResult;
$loader=require $argv[1];
foreach(['Result'] as $part){
    $loader->setPsr4('Galaxy'.chr(92).$part.chr(92),dirname($argv[1]).'/denetorus/galaxy-'.strtolower($part).'/src/');
}
$loader->setPsr4('Galaxy'.chr(92).'Routing'.chr(92), dirname($argv[1]).'/denetorus/galaxy-routing/src/');
$loader->setPsr4('Galaxy\\Application\\', $argv[2]);
$loader->setPsr4('Galaxy\\ApplicationConsole\\', dirname(__DIR__).'/src/');
use Galaxy\Application\PresenterInterface;
use Galaxy\ApplicationConsole\GApp;
use Galaxy\ApplicationConsole\{

    CommandInput,
    CommandParserInterface,
    Controller,
    ControllerConstructorInterface,
    ControllerScope,
    InputParser

};
use Galaxy\Application\ApplicationData;
use Psr\Container\ContainerInterface;
$root=__DIR__.'/startup-app';
$checks=0;
function same(mixed $a,mixed $b):void{
    global $checks;
    ++$checks;
    if($a!==$b){
        throw new RuntimeException(var_export([$a,$b],true));
    }
}

function rejects(Closure $f):void{

    try{
        $f();
    }catch(Throwable $e){
        same(false,GApp::isActive());
        return;
    }
    throw new RuntimeException('Invalid setting accepted');

}

final class StartupSpy implements PresenterInterface {

    public int $calls=0;
    public mixed $result;
    public string $name='';
    public ?object $data=null;
    public function present(GResult $r): void{

        $this->calls++;
        $this->result=$r;
        $this->name=GApp::data()->get('name');
        $this->data=GApp::data();
        same(true,GApp::isActive());
        try{
            GApp::run(root:APP_ROOT,input:[]);
            throw new RuntimeException('Nested run accepted');
        }catch(LogicException){
        }
        return;

    }

}

final class StartupConfiguredPresenter implements PresenterInterface {
    public static int $calls=0;
    public function present(GResult $r): void{
        self::$calls++;
        return;
    }
}

final class StartupConfigParser implements CommandParserInterface {

    public static int $calls=0;
    public function parse(array $tokens):CommandInput{
        self::$calls++;
        $i=(new InputParser())->parse($tokens);
        $i->setOption('mark','config');
        return $i;
    }

}

final class StartupParamParser implements CommandParserInterface {

    public int $calls=0;
    public function parse(array $tokens):CommandInput{
        $this->calls++;
        $i=(new InputParser())->parse($tokens);
        $i->setOption('mark','param');
        return $i;
    }

}

final class StartupConfigFactory implements ControllerConstructorInterface {
    public static int $calls=0;
    public function createController(string $class):Controller{
        self::$calls++;
        return new $class('configFactory');
    }
}

final class StartupParamFactory implements ControllerConstructorInterface {
    public int $calls=0;
    public function createController(string $class):Controller{
        $this->calls++;
        return new $class('paramFactory');
    }
}

final class StartupGuardApp extends GApp {

    protected function buildContainer(array $config): ContainerInterface {

        try {
            GApp::run(root: APP_ROOT, input: []);
            throw new RuntimeException('Nested build run accepted');
        } catch (LogicException) {
        }
        return parent::buildContainer($config);

    }

}

$spy=new StartupSpy();
$saved=$GLOBALS['argv'];
$GLOBALS['argv']=['script','console:echo','from-global'];
$r=GApp::run(root:$root,presenter:$spy);
same(['from-global'],$r->getAllData()['arguments']);
same('simple',$r->getAllData()['marker']);
same($r,$spy->result);
same(1,$spy->calls);
$pair=$spy->data;
$r=GApp::run(root:$root,input:[],presenter:$spy);
same(3,count($r->getAllData()['routes']));
same(false,$pair===$spy->data);
$r=GApp::run(root:$root,applicationConfig:'config/common.php',input:['console:echo'],presenter:$spy);
same('CommonName',$spy->name);
same('value',$spy->data->get('extra'));
$r=GApp::run(root:$root,applicationConfig:['name'=>'TableName'],input:['console:echo'],presenter:$spy);
same('TableName',$spy->name);
$r=GApp::run(root:$root,entryConfig:'config/entry.php',input:['console:echo'],presenter:$spy);
same('configFactory',$r->getAllData()['marker']);
same('config',$r->getAllData()['parsed']);
same('EntryName',$spy->name);
same(0,StartupConfiguredPresenter::$calls);
GApp::run(root:$root,entryConfig:'config/entry.php',input:['console:echo']);
same(1,StartupConfiguredPresenter::$calls);
$parser=new StartupParamParser();
$factory=new StartupParamFactory();
$r=GApp::run(
    root:$root,
    applicationConfig:[
        'name'=>'Common'
    ],
    entryConfig:'config/entry.php',
    input:[
        'console:echo'
    ],
    name:'ParameterName',
    presenter:$spy,
    options:[
        'inputParser'=>$parser,
        'controllerScope'=>new ControllerScope(realpath($root.'/param-scope'),'ParamScope'),
        'controllerConstructor'=>$factory
    ]
);
same('ParameterName',$spy->name);
same('paramFactory',$r->getAllData()['marker']);
same('param',$r->getAllData()['parsed']);
same(1,$parser->calls);
same(1,$factory->calls);
same($r,$spy->result);
$r=StartupGuardApp::run(root:$root,input:['console:echo'],presenter:$spy);
same(0,$r->getConsoleCode());
final class StartupRoutingExtractor implements InputParserInterface {
    public int $calls=0;
    public function parseRouteKey(mixed $input):?array{
        ++$this->calls;
        return (new CliInputParser())->parseRouteKey($input);
    }
}

$extractor=new StartupRoutingExtractor();
$r=GApp::run(root:$root,applicationConfig:['name'=>'CommonLower'],input:['console:echo'],presenter:$spy,
    options:['routingKeyExtractor'=>$extractor,'name'=>'OptionsName','presenter'=>StartupConfiguredPresenter::class]);
same(1,$extractor->calls);
same('OptionsName',$spy->name);
same(1,StartupConfiguredPresenter::$calls);
same($r,$spy->result);
$r=GApp::run(root:$root,input:['console:echo'],name:'NamedWins',presenter:$spy,
    options:['name'=>'OptionLower','presenter'=>StartupConfiguredPresenter::class]);
same('NamedWins',$spy->name);
same(1,StartupConfiguredPresenter::$calls);
$before=StartupConfigFactory::$calls;
GApp::run(root:$root,entryConfig:'config/entry.php',input:['help','console:echo'],presenter:$spy);
same($before,StartupConfigFactory::$calls);
foreach([
        static fn()=>GApp::run(root:$root,input:false,presenter:$spy),
        static fn()=>GApp::run(root:$root,applicationConfig:false),
        static fn()=>GApp::run(root:$root,applicationConfig:['unknown'=>'x']),
        static fn()=>GApp::run(root:$root,applicationConfig:['composition'=>stdClass::class]),
        static fn()=>GApp::run(root:$root,applicationConfig:['name'=>null]),
        static fn()=>GApp::run(root:$root,entryConfig:['typo'=>1]),
        static fn()=>GApp::run(root:$root,entryConfig:['pipeline'=>stdClass::class]),
        static fn()=>GApp::run(root:$root,entryConfig:['presenter'=>null]),
        static fn()=>GApp::run(root:$root,presenter:stdClass::class,input:[]),
        static fn()=>GApp::run(root:$root,options:['inputParser'=>null],input:[]),
        static fn()=>GApp::run(root:$root,options:['inputParser'=>stdClass::class],input:[]),
        static fn()=>GApp::run(root:$root,options:['controllerScope'=>['directory'=>'../','namespace'=>'App']],input:[]),
        static fn()=>GApp::run(
            root:$root,
            options:[
                'controllerScope'=>[
                    'directory'=>'src/Controller/Console',
                    'namespace'=>'App',
                    'extra'=>1
                ]
            ],
            input:[]
        ),
        static fn()=>GApp::run(root:$root,options:['controllerConstructor'=>stdClass::class],input:[]),
        static fn()=>GApp::run(root:$root,entryConfig:false),
        static fn()=>GApp::run(root:$root,unknown:1),
        static fn()=>GApp::run(root:$root,options:null),
        static fn()=>GApp::run(root:$root,options:['unknown'=>1]),
        static fn()=>GApp::run(root:$root,options:['routingKeyExtractor'=>null],input:[]),
    ] as $f){
    rejects($f);
}
same(0,GApp::run(root:$root,input:['console:echo'],presenter:$spy)->getConsoleCode());
foreach ([[123], [1 => 'console:echo']] as $invalidInput) {

    $presentations = $spy->calls;
    $result = GApp::run(root: $root, input: $invalidInput, presenter: $spy);
    same(4, $result->getBusinessCode());
    same(4, $result->getConsoleCode());
    same($result, $spy->result);
    same($presentations + 1, $spy->calls);
    same(false, $result->getAllData() !== []);

}
$GLOBALS['argv']=$saved;
echo 'PASS startup: ',
    $checks,
    ' assertions; root-only/optional configs/name/omitted-vs-empty/null/precedence/all overrides/strict errors'
        . '/active PresenterInterface/nested guard/recovery.',
    PHP_EOL;
