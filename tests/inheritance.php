<?php
declare(strict_types=1);

use Galaxy\ApplicationConsole\ConsoleDispatchStage;
use Galaxy\ApplicationConsole\PrepareInputStage;
use Galaxy\Application\Stages\PresentationStage;
use Galaxy\Application\Stages\DispatchStage;
use Galaxy\Result\GResult;
$loader=require $argv[1];
foreach(['Result','Routing','Validation'] as $part){
    $loader->setPsr4('Galaxy'.chr(92).$part.chr(92),dirname($argv[1]).'/denetorus/galaxy-'.strtolower($part).'/src/');
}
$loader->setPsr4('Galaxy\\Application\\',$argv[2]);
$loader->setPsr4('Galaxy\\ApplicationConsole\\',dirname(__DIR__).'/src/');
use Galaxy\Application\GApp as Base;
use Galaxy\Application\PresenterInterface;
use Galaxy\ApplicationConsole\GApp as ConsoleApp;
use Galaxy\Application\ApplicationData;
use Psr\Container\ContainerInterface;
final class S {
    public static int $checks=0;
    public static string $expected='';
    public static mixed $owner,$data,$container,$config;
}

function same(mixed $a,mixed $b):void{
    ++S::$checks;
    if($a!==$b){
        throw new RuntimeException(var_export([$a,$b],true));
    }
}

function fails(Closure $f):void{

    try{
        $f();
    }catch(LogicException){
        same(true,true);
        return;
    }
    throw new RuntimeException('Expected guard/config error');

}

final class InspectConsoleDispatchStage extends ConsoleDispatchStage
{
    protected function dispatch(array $input): GResult
    {
        S::$config = Base::data()->get('execution')['entry'];
        return parent::dispatch($input);
    }
}

class FirstApp extends ConsoleApp {

    protected static function defaultStages(): array
    {
        return [PrepareInputStage::class, InspectConsoleDispatchStage::class, PresentationStage::class];
    }

    protected static function getDefaultApplicationConfig(): array {
        return self::mergeConfigs(parent::getDefaultApplicationConfig(), [
            'name' => 'first', 'data' => ['levels' => ['one' => 1, 'shared' => 'first']],
        ]);
    }

    protected static function getDefaultEntryConfig(): array {
        return self::mergeConfigs(parent::getDefaultEntryConfig(), [
            'options' => ['nested' => ['one' => 1, 'shared' => 'first', 'deep' => ['one' => 1]], 'list' => ['a', 'b']],
        ]);
    }

}

class SecondApp extends FirstApp {

    protected static function getDefaultApplicationConfig(): array {
        return self::mergeConfigs(parent::getDefaultApplicationConfig(), [
            'name' => 'second', 'data' => ['levels' => ['two' => 2, 'shared' => 'second']],
        ]);
    }

    protected static function getDefaultEntryConfig(): array {
        return self::mergeConfigs(parent::getDefaultEntryConfig(), [
            'options' => ['nested' => ['two' => 2, 'shared' => 'second', 'deep' => ['two' => 2]], 'list' => ['c']],
        ]);
    }

    protected static function defaultInput():array{
        return ['console:echo','hook-input'];
    }

}

final class GenericDispatchStage extends DispatchStage
{
    protected function dispatch(array $i): GResult{
        GenericApp::$input = $i;
        return new GResult();
    }
}

final class GenericApp extends Base{
    public static mixed $input;
    protected static function defaultStages(): array
    {
        return [GenericDispatchStage::class, PresentationStage::class];
    }
}

final class OwnerPresenter implements PresenterInterface {

    public int $calls=0;
    public mixed $received;
    public function present(GResult $r): void{

        ++$this->calls;
        $this->received=$r;
        S::$owner=Base::application();
        S::$data=Base::data();
        S::$container=Base::container();
        same(S::$expected,get_class(S::$owner));
        foreach([Base::class,ConsoleApp::class,FirstApp::class,SecondApp::class] as $c){
            same(S::$owner,$c::application());
            same(S::$data,$c::data());
            same(S::$container,$c::container());
        }
        fails(static fn()=>Base::run(root:APP_ROOT));
        fails(static fn()=>ConsoleApp::run(root:APP_ROOT,input:[]));
        same(S::$owner,Base::application());
        same(false,Base::data()->has('ready'));
        same(false,Base::data()->has('events'));
        return;

    }

}

final class NestedBuildApp extends SecondApp{

    protected function buildContainer(array $c):ContainerInterface{
        same(false,Base::isActive());
        fails(static fn()=>Base::run(root:APP_ROOT));
        fails(static fn()=>SecondApp::run(root:APP_ROOT,input:[]));
        return parent::buildContainer($c);
    }

}

$root=__DIR__.'/startup-app';
$spy=new OwnerPresenter();
same(false,(new ReflectionClass(Base::class))->isFinal());
foreach(['run','data','container','application','isActive','path'] as $m){
    $r=new ReflectionMethod(Base::class,$m);
    same(true,$r->isFinal()&&$r->isPublic()&&$r->isStatic());
    same(Base::class,(new ReflectionMethod(SecondApp::class,$m))->getDeclaringClass()->getName());
}
same(
    true,
    (new ReflectionMethod(
            Base::class,
            '__construct'
        ))->isFinal()
    &&(new ReflectionMethod(
            Base::class,
            '__construct'
        ))->isProtected()
);
S::$expected=SecondApp::class;
$r=SecondApp::run(root:$root,presenter:$spy);
same(['hook-input'],$r->getAllData()['arguments']);
same($r,$spy->received);
same(false,Base::isActive());
same(false,S::$data->has('ready'));
same(['one'=>1,'shared'=>'second','two'=>2],S::$data->get('levels'));
same(['one'=>1,'shared'=>'second','deep'=>['one'=>1,'two'=>2],'two'=>2],S::$config['options']['nested']);
same(['c'],S::$config['options']['list']);
$firstOwner=S::$owner;
$firstData=S::$data;
$r=SecondApp::run(root:$root,input:[],presenter:$spy);
same(3,count($r->getAllData()['routes']));
same(false,$firstOwner===S::$owner);
same(false,$firstData===S::$data);
$r=SecondApp::run(
    root:$root,
    applicationConfig:[
        'data'=>[
            'levels'=>[
                'config'=>3
            ]
        ]
    ],
    entryConfig:[
        'options'=>[
            'nested'=>[
                'config'=>3,
                'shared'=>'config'
            ]
        ]
    ],
    options:[
        'options'=>[
            'nested'=>[
                'explicit'=>4,
                'shared'=>'explicit'
            ]
        ],
        'name'=>'options'
    ],
    name:'named',
    presenter:$spy,
    input:[
        'console:echo'
    ]
);
same(['one'=>1,'shared'=>'second','two'=>2,'config'=>3],S::$data->get('levels'));
same(
    [
        'one'=>1,
        'shared'=>'explicit',
        'deep'=>[
            'one'=>1,
            'two'=>2
        ],
        'two'=>2,
        'config'=>3,
        'explicit'=>4
    ],
    S::$config[
        'options'
    ][
        'nested'
    ]
);
same('named',S::$data->get('name'));
S::$expected=ConsoleApp::class;
$saved=$GLOBALS['argv'];
$GLOBALS['argv']=['script','console:echo','from-argv'];
$r=ConsoleApp::run(root:$root,presenter:$spy);
same(['from-argv'],$r->getAllData()['arguments']);
same(0,ConsoleApp::run(root:$root,input:null,presenter:$spy)->getConsoleCode());
$GLOBALS['argv']=$saved;
S::$expected=NestedBuildApp::class;
NestedBuildApp::run(root:$root,input:['console:echo'],presenter:$spy);
same(true,Base::run(root:$root,stages:[]) instanceof GResult);
S::$expected=GenericApp::class;
$object=['payload'=>new stdClass()];
same(true,GenericApp::run(root:$root,entryConfig:['presenter'=>$spy],input:$object) instanceof GResult);
 same($object,GenericApp::$input);
same(true,GenericApp::run(root:$root,entryConfig:['presenter'=>$spy],input:null) instanceof GResult);
 same([],GenericApp::$input);
same(false,Base::isActive());
fails(Base::data(...));
fails(ConsoleApp::container(...));
class BadCommonDefaults extends ConsoleApp {
    protected static function getDefaultApplicationConfig(): array {
        return self::mergeConfigs(parent::getDefaultApplicationConfig(), ['typo' => 'not-allowed']);
    }
}

class MissingCommonDefaults extends ConsoleApp {
    protected static function getDefaultApplicationConfig(): array {
        return [];
    }
}
set_error_handler(static function(int $n,string $message):never{
        throw new ErrorException($message,0,$n);
    });
try{
    fails(static fn()=>BadCommonDefaults::run(root:$root,input:[],presenter:$spy));
    fails(static fn()=>MissingCommonDefaults::run(root:$root,input:[],presenter:$spy));
}finally{
    restore_error_handler();
}
echo 'PASS inheritance: ',
    S::$checks,
    ' checks; final shared methods/actual subclass owner/two-level nested defaults/precedence/input/guards/recovery.',
    PHP_EOL;
