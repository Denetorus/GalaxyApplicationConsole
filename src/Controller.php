<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use Galaxy\Result\GResult;
use LogicException;
use Galaxy\Validation\{GValidator, ValidationRuleInterface, ValidationResult};

abstract class Controller
{

    protected GResult $result;
    private bool $claimed = false;

    public function __construct() {
        $this->result = new GResult(name: static::class);
    }

    public static function describeAction(string $action): ?ActionDefinition {
        return null;
    }

    final public function claimForExecution(): void
    {

        if (!isset($this->result)) {
            throw new LogicException('Controller parent constructor must run.');
        }
        if ($this->claimed) {
            throw new LogicException('Controller instances cannot be reused.');
        }
        $this->claimed = true;

    }

    protected function addMissingParameterError(string $name): void {
        $this->result->addError(4, 'A required parameter is missing.', consoleCode: 4);
    }

    protected function addInvalidParameterError(string $name, string $reason): void {
        $this->result->addError(5, 'A parameter value is invalid.', consoleCode: 4);
    }

    protected function requireOption(
        CommandInput $input,
        string $name,
        ValidationRuleInterface $rule,
        bool $asArray = false,
    ): bool
    {
        if (!$input->hasOption($name)) {
            $this->addMissingParameterError($name);
            return false;
        }
        return $this->validateOptionValue($input, $name, $rule, $asArray);
    }

    protected function validateOptionalOption(
        CommandInput $input,
        string $name,
        ValidationRuleInterface $rule,
        bool $asArray = false,
    ): bool
    {
        if (!$input->hasOption($name)) {
            return true;
        }
        return $this->validateOptionValue($input, $name, $rule, $asArray);
    }

    private function validateOptionValue(
        CommandInput $input,
        string $name,
        ValidationRuleInterface $rule,
        bool $asArray,
    ): bool
    {

        $value = $input->getOption($name);
        if ($asArray && !is_array($value)) {
            $value = [$value];
            $input->setOption($name, $value);
        }

        $validation = $this->validateParameterValue($name, $value, $rule);
        if ($validation->isValid()) {
            $input->setOption($name, $validation->getNormalizedValue());
        }
        return $validation->isValid();

    }

    protected function requireArgument(CommandInput $input, int $index): bool
    {
        if ($input->hasArgument($index)) {
            return true;
        }

        $this->addMissingParameterError((string)$index);
        return false;
    }

    protected function validateParameter(string $name, mixed $value, ValidationRuleInterface $rule): bool
    {
        return $this->validateParameterValue($name, $value, $rule)->isValid();
    }

    private function validateParameterValue(string $name, mixed $value, ValidationRuleInterface $rule): ValidationResult
    {

        $validation = GValidator::validate($value, $rule);
        foreach ($validation->errors as $error) {

            $locator = $error->key === null ? '' : 'key[' . json_encode(
                $error->key,
                JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE
            ) . ']: ';
            $this->addInvalidParameterError(
                $name,
                $locator . 'expected ' . $error->expectedType . ' (' . $error->reason . ')'
            );

        }
        return $validation;

    }

}
