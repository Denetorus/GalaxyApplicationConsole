<?php
declare(strict_types=1);

use Galaxy\Validation\Rule\MixedRule;
use Galaxy\Validation\Rule\ArrayIntegerRule;
use Galaxy\Validation\Rule\IntegerRule;
use Galaxy\Validation\Rule\ArrayRule;
use Galaxy\ApplicationConsole\{CommandInput, InputParser,
    Controller, ControllerConstructorInterface, ControllerScope, ConsoleRunner, NameMatcher};
use Galaxy\Result\GResult;
use Galaxy\Validation\{GValidator,ValidationRuleInterface,ValidationResult,ValidationError};

if (!isset($argv[1]) || !is_dir($argv[1])) {
    throw new RuntimeException('Supply explicit Result src directory.');
}

$resultSource = realpath($argv[1]);
$packageRoot = dirname(__DIR__);
spl_autoload_register(
    static function (string $class) use ($resultSource, $packageRoot): void {

        foreach ([
                'Galaxy\\ApplicationConsole\\' => $packageRoot . '/src/',
                'Galaxy\\Result\\' => $resultSource . '/',
                'Galaxy\\Validation\\' => dirname(
                    dirname(
                        $resultSource
                    )
                ) . '/galaxy-validation/src/'
            ] as $prefix => $path) {

            if (str_starts_with($class, $prefix)) {
                $file = $path . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
                return;
            }

        }

    }
);
$count = 0;
function same(mixed $expected, mixed $actual): void {
    global $count;
    ++$count;
    if ($expected !== $actual) {
        throw new RuntimeException('Assertion failed: ' . var_export([$expected, $actual], true));
    }
}

function fails(Closure $call, string $class = LogicException::class): Throwable {

    try {
        $call();
    } catch (Throwable $e) {
        same(true, $e instanceof $class);
        return $e;
    }
    throw new RuntimeException('Expected failure.');

}

function incrementDecimal(string $value): string {

    $a = str_split($value);
    for ($i = count($a)-1; $i >= 0; --$i) {
        if ($a[$i] !== '9') {
            $a[$i] = (string)((int)$a[$i]+1);
            return implode('', $a);
        }
        $a[$i] = '0';
    }
    return '1' . implode('', $a);

}

$parser = new InputParser();
$tokens = ['--tag=a=b', '--tag', '--tag=', '--flag', '--flag', 'x', '', '--', '--help', '--x=1'];
$copy = $tokens;
$input = $parser->parse($tokens);
same($copy, $tokens);
same(['a=b', true, ''], $input->getOption('tag'));
same([true, true], $input->getOption('flag'));
same(['x', '', '--help', '--x=1'], $input->getArguments());
same(false, method_exists($input, 'getArgv'));
same('1', $parser->parse(['--1=1', '--01=2'])->getOption('1'));
same('2', $parser->parse(['--1=1', '--01=2'])->getOption('01'));
foreach (['--=secret', '---x', '--bad key=secret'] as $bad) {
    fails(static fn () => $parser->parse([$bad]));
}
foreach ([[1 => 'x'], ['x', 7]] as $bad) {
    fails(static fn () => $parser->parse($bad));
}

foreach ([null, false, 0, '', []] as $value) {
    $input->setOption('present', $value);
    same(true, $input->hasOption('present'));
    same($value, $input->getOption('present'));
}

$scalar = 1;
$object = new stdClass();
$value = ['x' => &$scalar, 'nested' => ['o' => $object]];
$input->setOption('copy', $value);
$scalar = 9;
same(1, $input->getOption('copy')['x']);
$clone = clone $input;
$v = $clone->getOption('copy');
$v['nested']['new'] = 2;
$clone->setOption('copy', $v);
same(false, array_key_exists('new', $input->getOption('copy')['nested']));
same($object, $clone->getOption('copy')['nested']['o']);
$cycle = [];
$cycle['self'] =& $cycle;
fails(static fn () => $input->setOption('cycle', $cycle));
foreach ([0, PHP_INT_MAX, PHP_INT_MIN, '0', '+001', '-0', (string)PHP_INT_MIN, (string)PHP_INT_MAX] as $v) {
    same(true, GValidator::validate($v, new IntegerRule(false))->isValid());
}
foreach ([
        '',
        ' 1',
        '1 ',
        '1.0',
        '1e3',
        '0x10',
        true,
        false,
        null,
        1.0,
        [],
        incrementDecimal(
            (string)PHP_INT_MAX
        ),
        '-' . incrementDecimal(
            substr(
                (string)PHP_INT_MIN,
                1
            )
        )
    ] as $v) {
    same(false, GValidator::validate($v, new IntegerRule(false))->isValid());
}
same(true, GValidator::validate([], new ArrayIntegerRule(false))->isValid());
same(true, GValidator::validate(['first' => '10', 7 => -1], new ArrayIntegerRule(false))->isValid());
$bad = GValidator::validate(['ok' => '10', 'second' => 'bad', 7 => true], new ArrayIntegerRule(false));
same(['second', 7], array_column($bad->errors, 'key'));
same(['invalid_integer', 'type_mismatch'], array_column($bad->errors, 'reason'));
same(
    'array',
    GValidator::validate(
        '10',
        new ArrayIntegerRule(false
        )
    )->errors[
        0
    ]->expectedType
);
same(true, GValidator::validate($object, new MixedRule())->isValid());
fails(static fn () => new IntegerRule(options: ['unsupported' => 1]));
$one = new ValidationError('type_mismatch', 'string', 4);
$two = new ValidationError('invalid_integer', 'integer');
$list = [&$one];
$dto = ValidationResult::createFailure($list);
$one = $two;
same('type_mismatch', $dto->errors[0]->reason);
fails(static fn () => ValidationResult::createFailure([2 => $two]));
fails(static fn () => ValidationResult::createFailure(['bad']));
same(['reason', 'expectedType', 'key'], array_keys(get_object_vars($two)));
same(['errors'], array_keys(get_object_vars($dto)));

$helper = new class extends Controller {

    public function check(CommandInput $in, bool $optional, ValidationRuleInterface $rule, bool $array): bool {
        return $optional
            ? $this->validateOptionalOption($in, 'x', $rule, $array)
            : $this->requireOption($in, 'x', $rule, $array);
    }

    public function output(): GResult {
        return $this->result;
    }

};
$in = new CommandInput();
same(true, $helper->check($in, true, new IntegerRule(false), true));
same(false, $in->hasOption('x'));
same(false, $helper->check($in, false, new IntegerRule(false), true));
same(4, $helper->output()->getBusinessCode());
same(4, $helper->output()->getConsoleCode());
$in->setOption('x', 'bad');
same(false, $helper->check($in, false, new ArrayIntegerRule(false), true));
same(['bad'], $in->getOption('x'));
$in->setOption('x', ['good' => '10', 'a' => false, 'b' => 'x']);
same(false, $helper->check($in, false, new ArrayIntegerRule(false), true));
same(4, count($helper->output()->getErrors())); // missing + bad + two errors, no reset
same(true, $helper->check($in, true, new MixedRule(), false));
same(4, count($helper->output()->getErrors()));
$binaryInput = new CommandInput();
$binaryInput->setOption('x', [chr(255) => false]);
$binaryValidation = GValidator::validate($binaryInput->getOption('x'), new ArrayIntegerRule(false));
same(chr(255), $binaryValidation->errors[0]->key);
$binaryHelper = new class extends Controller {
    public function run(CommandInput $i): array {
        return [$this->requireOption($i, 'x', new ArrayIntegerRule(false)), $this->result];
    }
};
[$valid, $binaryResult] = $binaryHelper->run($binaryInput);
same(false, $valid);
same(5, $binaryResult->getBusinessCode());
same(4, $binaryResult->getConsoleCode());
$policy = new class extends Controller {

    protected function addMissingParameterError(string $name): void {
        $this->result->addError(92, 'Own missing.', consoleCode: 4);
    }

    public function run(CommandInput $i): GResult {
        $this->requireOption($i, 'x', new MixedRule());
        return $this->result;
    }

};
same(92, $policy->run(new CommandInput())->getBusinessCode());
same('Salary', NameMatcher::findMatchingName(['Salary', 'Assets'], 'SALARY'));
fails(static fn () => NameMatcher::findMatchingName(['Salary', 'salary'], 'other'));

same(false, GValidator::validate('10', new IntegerRule())->isValid());
$normalized = GValidator::validate(['x'=>'0010',7=>'-3'],new ArrayIntegerRule(false));
same(['x'=>10,7=>-3],$normalized->getNormalizedValue());
$invalid = GValidator::validate(['ok'=>'10','bad'=>'not-in-diagnostics'],new ArrayIntegerRule(false));
fails(static fn()=>$invalid->getNormalizedValue());
$conversion = new class extends Controller {
    public function normalize(CommandInput $i):bool{
        return $this->requireOption($i,'x',new ArrayIntegerRule(false));
    }
};
$partial = new CommandInput();
$partial->setOption('x',['ok'=>'10','bad'=>'bad']);
same(false,$conversion->normalize($partial));
same(['ok'=>'10','bad'=>'bad'],$partial->getOption('x'));
$partial->setOption('x',['ok'=>'10']);
same(true,$conversion->normalize($partial));
same(['ok'=>10],$partial->getOption('x'));
same(false, GValidator::validate(0, new IntegerRule(false, ['min' => 1]))->isValid());
same(true, GValidator::validate('1', new IntegerRule(false, ['min' => 1]))->isValid());
$interfaceRule = new class implements ValidationRuleInterface {
    public function validate(mixed $value): array {
        return [[], (string) $value];
    }
};
$customInput = new CommandInput();
$customInput->setOption('x', 12);
same(true, $helper->check($customInput, true, $interfaceRule, false));
same('12', $customInput->getOption('x'));
$customInput->setOption('x', ['001']);
same(true, $helper->check($customInput, true, new ArrayRule(new IntegerRule(false)), false));
same([1], $customInput->getOption('x'));
require __DIR__ . '/fixtures/Base.php';
$factory = new class implements ControllerConstructorInterface {

    public array $calls = [];
    public ?Throwable $failure = null;
    public ?Controller $cached = null;
    public function createController(string $class): Controller {
        $this->calls[] = $class;
        if ($this->failure) {
            throw $this->failure;
        }
        return $this->cached ?? new $class();
    }

};
$runner = new ConsoleRunner(new ControllerScope(__DIR__ . '/controllers', 'NativeFixture'), $factory);
ob_start();
$first = $runner->runCommand(['ECHO', 'file', '--tag=one', '--tag=two']);
$second = $runner->runCommand(['echo@DEFAULT']);
same(['file'], $first->getAllData()['arguments']);
same(['one','two'], $first->getAllData()['tag']);
same(false, $first === $second);
same(2, count($factory->calls));
same('NativeFixture\\EchoController', $factory->calls[0]);
$before = count($factory->calls);
foreach ([['missing'], ['echo@absent'], ['OnlyIndex']] as $a) {
    $r = $runner->runCommand($a);
    same(3, $r->getBusinessCode());
    same(3, $r->getConsoleCode());
}
foreach ([
        [],
        [
            'echo@'
        ],
        [
            'echo@@x'
        ],
        [
            '../echo'
        ],
        [
            'echo',
            '--=secret'
        ],
        [
            'help',
            'echo',
            'extra'
        ],
        [
            'echo',
            '--help=x'
        ],
        [
            'echo',
            '--help',
            '--help'
        ]
    ] as $a) {
    $r = $runner->runCommand($a);
    same(4, $r->getBusinessCode());
    same(4, $r->getConsoleCode());
    same(false, str_contains(json_encode($r->getErrors()), 'secret'));
}
same($before, count($factory->calls));
same(0, $runner->runCommand(['OnlyIndex@index'])->getBusinessCode());
same(0, $runner->runCommand(['nEsTeD:dEeP'])->getBusinessCode());
same(0, $runner->runCommand(['Ä'])->getBusinessCode());
same(3, $runner->runCommand(['ä'])->getBusinessCode());
$before = count($factory->calls);
foreach ([['help', 'echo'], ['echo', '--help'], ['echo', '--help', '--other=unused']] as $a) {
    $r = $runner->runCommand($a);
    same(0, $r->getBusinessCode());
    same('Echo@Default', $r->getAllData()['name']);
}

$catalog = $runner->buildCommandCatalog();
same(true, count($catalog->getAllData()['commands']) >= 5);
same($before, count($factory->calls));
same(4, $runner->runCommand(['Probe@Check'])->getBusinessCode());
same(5, $runner->runCommand(['Probe@Check', '--count=bad'])->getBusinessCode());
$r = $runner->runCommand(['Probe@Check', '--count=10', '--tag=a', '--tag', '--tag']);
same(5, $r->getBusinessCode());
same(2, count($r->getErrors()));
$exception = new RuntimeException('Original constructor');
$factory->failure = $exception;
same($exception, fails(static fn () => $runner->runCommand(['echo']), RuntimeException::class));
$factory->failure = null;
$factory->cached = new NativeFixture\EchoController();
$runner->runCommand(['echo']);
fails(static fn () => $runner->runCommand(['echo']));
$factory->cached = null;
$invalid = new ConsoleRunner(new ControllerScope(__DIR__ . '/invalid', 'InvalidFixture'), $factory);
fails(static fn () => $invalid->runCommand(['Bad@Oops']));
fails(static fn () => $invalid->runCommand(['Wrong']));
same(0, $invalid->runCommand(['Describe'])->getBusinessCode());
fails(static fn () => $invalid->runCommand(['Describe', '--help']), RuntimeException::class);
same(0,$invalid->runCommand(['Throw','--help'])->getBusinessCode());
$actionFailure = new RuntimeException('Original action');
InvalidFixture\ThrowController::$failure = $actionFailure;
same($actionFailure, fails(static fn () => $invalid->runCommand(['Throw']), RuntimeException::class));
fails(static fn () => $invalid->runCommand(['NoParent']));
$factory->cached = new NativeFixture\EchoController();
fails(static fn () => $runner->runCommand(['Probe@Check']));
$factory->cached = null;
$scopeRoot = getenv('GF0031_SCOPE_ROOT');
if (is_string($scopeRoot) && $scopeRoot !== '') {
    $linked = new ConsoleRunner(new ControllerScope($scopeRoot,'LinkedFixture'),$factory);
    $beforeLinked = count($factory->calls);
    fails(static fn () => $linked->runCommand(['linked:Echo']));
    same($beforeLinked,count($factory->calls));
}
same('', ob_get_clean());
foreach (get_declared_classes() as $class) {

    same(
        false,
        str_starts_with(
            $class,
            'Symfony\\'
        )
        || str_starts_with(
            $class,
            'Galaxy\\Core\\'
        )
        || str_starts_with(
            $class,
            'GalaxyDemo\\'
        )
    );

}
echo 'PASS: ',
    $count,
    ' assertions; native parser/input/validator/helpers/discovery/inherited/default/help/collision/errors'
        . '/factory freshness/output0; no Symfony/Core/Demo autoload.',
    PHP_EOL;
