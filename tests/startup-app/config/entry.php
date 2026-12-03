<?php
return [
    'name'=>'EntryName',
    'presenter'=>StartupConfiguredPresenter::class,
    'inputParser'=>StartupConfigParser::class,
    'controllerScope'=>[
        'directory'=>'config-scope',
        'namespace'=>'ConfigScope'
    ],
    'controllerConstructor'=>StartupConfigFactory::class
];
