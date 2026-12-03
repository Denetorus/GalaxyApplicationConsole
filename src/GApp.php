<?php
declare(strict_types=1);
namespace Galaxy\ApplicationConsole;

use Galaxy\Application\GApp as BaseGApp;
use Galaxy\Application\Stages\PresentationStage;
use InvalidArgumentException;

use Galaxy\Application\ApplicationValidator;
use Galaxy\Application\RequestLogging;
use Galaxy\Routing\Input\InputParserInterface as RoutingInputParserInterface;
use Galaxy\Routing\Input\CliInputParser;

// Defaults and environment hooks only. All runtime/state/lifecycle belongs to the base.
class GApp extends BaseGApp
{

    protected static function logRequestStart(): void
    {

        RequestLogging::start('cli', static function (array $input): array {
            $command = $input[0] ?? null;
            return is_string($command) && preg_match('/\A[A-Za-z_][A-Za-z0-9_:@.-]*\z/D', $command)
                ? ['command' => $command]
                : [];
        });

    }

    protected static function logRequestFinish(): void
    {
        RequestLogging::finish();
    }

    protected static function defaultStages(): array
    {
        return [PrepareInputStage::class, ConsoleDispatchStage::class, PresentationStage::class];
    }

    protected static function getDefaultApplicationConfig(): array
    {
        return self::mergeConfigs(parent::getDefaultApplicationConfig(), ['name' => 'Console application']);
    }

    protected static function getDefaultEntryConfig(): array
    {

        $defaults = self::mergeConfigs(parent::getDefaultEntryConfig(), [
            'presenter' => ConsolePresenter::class,
            'inputParser' => InputParser::class,
            'routingKeyExtractor' => CliInputParser::class,
            'routingPrefix' => 'console:',
            'controllerScope' => ['directory' => 'src/Controller/Console', 'namespace' => 'App\\Controller\\Console'],
            'controllerConstructor' => ContainerControllerConstructor::class,
        ]);

        $file = APP_ROOT . '/config/console.php';
        if (!file_exists($file) && !is_link($file)) {
            return $defaults;
        }

        $config = require self::path('config/console.php');
        if (!is_array($config)) {
            throw new InvalidArgumentException('Configuration must be a table.');
        }
        return self::mergeConfigs($defaults, $config);

    }


    protected static function defaultInput(): array
    {
        if(!isset($GLOBALS['argv'])||!is_array($GLOBALS['argv'])){
            throw new InvalidArgumentException('Console argv is unavailable.');
        }
        return array_slice($GLOBALS['argv'],1);
    }

    protected static function validateEntry(array $entry): void
    {

        ApplicationValidator::keys(
            $entry,
            [
                'presenter',
                'options',
                'name',
                'inputParser',
                'routingKeyExtractor',
                'routingPrefix',
                'controllerScope',
                'controllerConstructor'
            ]
        );
        parent::validateBaseEntry($entry);
        ApplicationValidator::component($entry['inputParser'],CommandParserInterface::class,true);
        ApplicationValidator::component($entry['routingKeyExtractor'],RoutingInputParserInterface::class,true);
        ApplicationValidator::component($entry['controllerConstructor'],ControllerConstructorInterface::class,true);
        if (!is_string($entry['routingPrefix']) || ($entry['routingPrefix'] !== ''
            && !preg_match('/\A[A-Za-z_][A-Za-z_0-9]*:\z/D', $entry['routingPrefix']))) {
            throw new InvalidArgumentException('Invalid console routing prefix.');
        }
        ConsoleSettings::resolveControllerScope($entry['controllerScope']);

    }

}
