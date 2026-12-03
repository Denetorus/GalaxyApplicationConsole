<?php
declare(strict_types=1);

$loader = require (getenv('GALAXY_EXAMPLE_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php');

use Galaxy\ApplicationConsole\GApp;

require __DIR__ . '/src/Controller/Console/HelloController.php';

$result = GApp::run(root: __DIR__, entryConfig: ['routingPrefix' => '']);
exit($result->getConsoleCode());
