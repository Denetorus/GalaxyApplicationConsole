<?php
declare(strict_types=1);

namespace Galaxy\ApplicationConsole;

use Galaxy\Application\PresenterInterface;

use Closure;
use Galaxy\Result\GResult;

final class ConsolePresenter implements PresenterInterface
{

    private readonly Closure $write;
    private readonly Closure $error;

    public function __construct(?Closure $write = null, ?Closure $error = null)
    {
        $this->write = $write ?? static fn (string $line) => fwrite(STDOUT, $line . PHP_EOL);
        $this->error = $error ?? static fn (string $line) => fwrite(STDERR, $line . PHP_EOL);
    }

    public function present(GResult $result): void
    {

        foreach ($result->getMessages() as $message) {
            ($this->write)($this->formatEntry($message));
        }
        foreach ($result->getWarnings() as $warning) {
            ($this->write)('WARNING [' . $warning['code'] . ']: ' . $this->formatEntry($warning));
        }
        foreach ($result->getErrors() as $error) {
            ($this->error)('ERROR [' . $error['code'] . ']: ' . $this->formatEntry($error));
        }

        $data = $result->getAllData();
        if ($data !== []) {
            ($this->write)(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
        return;

    }

    private function formatEntry(array $entry): string
    {

        $text = $entry['text'];
        if ($entry['originPath'] !== '') {
            $text = '[' . $entry['originPath'] . '] ' . $text;
        }
        if ($entry['context'] !== []) {
            $text .= ' ' . json_encode($entry['context'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        return $text;

    }

}
