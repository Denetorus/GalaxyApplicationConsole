<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use Galaxy\Application\Stages\DispatchStage;
use Galaxy\Result\GResult;
use Galaxy\Routing\GRouter;
use Galaxy\Routing\RouteTable;

class ConsoleDispatchStage extends DispatchStage
{

    protected function dispatch(array $input): GResult
    {

        $config = GApp::data()->get('execution')['entry'];
        $data = GApp::data();
        $class = $config['routingKeyExtractor'];
        $extractor = is_string($class) ? new $class() : $class;
        $options = [
            'scope' => ConsoleSettings::resolveControllerScope($config['controllerScope']),
            'constructor' => $config['controllerConstructor'],
            'parser' => $config['inputParser'],
            'routingPrefix' => $config['routingPrefix'],
            'observer' => $data->has('observeCreation') ? $data->get('observeCreation') : null,
        ];
        if ($config['routingPrefix'] === '') {
            return (new ConsoleAdapter($options))->dispatch($input);
        }

        $table = new RouteTable(
            [[
                'kind' => 'prefix', 'key' => [substr($config['routingPrefix'], 0, -1)], 'targetId' => 'console',
                'description' => 'Native Controller console',
            ]],
            [['targetId' => 'console', 'adapter' => ConsoleAdapter::class, 'options' => $options]],
        );
        return (new GRouter($table, $extractor))->dispatch($input);

    }

}
