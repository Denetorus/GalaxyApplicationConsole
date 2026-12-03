<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

final readonly class ActionDefinition
{
    public function __construct(public string $description = '', public string $usage = '') {
    }
}
