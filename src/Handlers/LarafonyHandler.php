<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog\Handlers;

use Larafony\Framework\Log\Contracts\HandlerContract;
use Larafony\Framework\Log\Message;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

/**
 * Monolog handler that delegates to Larafony's HandlerContract.
 *
 * This allows using Larafony's native handlers (FileHandler, DatabaseHandler)
 * as Monolog handlers, providing interoperability between the two systems.
 */
final class LarafonyHandler extends AbstractProcessingHandler
{
    public function __construct(
        private readonly HandlerContract $handler,
        Level $level = Level::Debug,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        $message = new Message(
            level: $this->mapLevel($record->level),
            message: $record->message,
            context: new \Larafony\Framework\Log\Context($record->context),
            metadata: \Larafony\Framework\Log\Metadata::create()
        );

        $this->handler->handle($message);
    }

    private function mapLevel(Level $level): \Larafony\Framework\Enums\Log\LogLevel
    {
        return match ($level) {
            Level::Emergency => \Larafony\Framework\Enums\Log\LogLevel::EMERGENCY,
            Level::Alert => \Larafony\Framework\Enums\Log\LogLevel::ALERT,
            Level::Critical => \Larafony\Framework\Enums\Log\LogLevel::CRITICAL,
            Level::Error => \Larafony\Framework\Enums\Log\LogLevel::ERROR,
            Level::Warning => \Larafony\Framework\Enums\Log\LogLevel::WARNING,
            Level::Notice => \Larafony\Framework\Enums\Log\LogLevel::NOTICE,
            Level::Info => \Larafony\Framework\Enums\Log\LogLevel::INFO,
            Level::Debug => \Larafony\Framework\Enums\Log\LogLevel::DEBUG,
        };
    }
}
