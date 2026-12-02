<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog;

use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;
use Stringable;

/**
 * Monolog-based logger adapter for Larafony.
 *
 * Wraps Monolog's Logger to integrate with Larafony's logging system,
 * providing access to all Monolog features while maintaining PSR-3 compliance.
 *
 * Features:
 * - Full Monolog handler support (file, stream, syslog, slack, etc.)
 * - Processor support (introspection, memory, web, etc.)
 * - Formatter support (line, json, html, etc.)
 * - Channel-based logging
 * - Context interpolation
 *
 * Example usage:
 * ```php
 * $logger = MonologLogger::create('app')
 *     ->pushHandler(new StreamHandler('app.log', Level::Warning))
 *     ->pushProcessor(new IntrospectionProcessor());
 *
 * $logger->error('Database connection failed', ['host' => 'localhost']);
 * ```
 */
final class MonologLogger implements LoggerInterface
{
    use LoggerTrait;

    public function __construct(
        private readonly Logger $monolog,
    ) {
    }

    /**
     * Create a new MonologLogger with a channel name.
     */
    public static function create(string $channel = 'app'): self
    {
        return new self(new Logger($channel));
    }

    /**
     * Get the underlying Monolog logger.
     */
    public function getMonolog(): Logger
    {
        return $this->monolog;
    }

    /**
     * Add a handler to the logger.
     *
     * @param \Monolog\Handler\HandlerInterface $handler
     */
    public function pushHandler(\Monolog\Handler\HandlerInterface $handler): self
    {
        $this->monolog->pushHandler($handler);
        return $this;
    }

    /**
     * Add a processor to the logger.
     *
     * @param callable|\Monolog\Processor\ProcessorInterface $processor
     */
    public function pushProcessor(callable|\Monolog\Processor\ProcessorInterface $processor): self
    {
        $this->monolog->pushProcessor($processor);
        return $this;
    }

    /**
     * Set the timezone for the logger.
     */
    public function setTimezone(\DateTimeZone $timezone): self
    {
        $this->monolog->setTimezone($timezone);
        return $this;
    }

    /**
     * Get the channel name.
     */
    public function getName(): string
    {
        return $this->monolog->getName();
    }

    /**
     * @param mixed $level
     * @param Stringable|string $message
     * @param array<string, mixed> $context
     */
    public function log($level, Stringable|string $message, array $context = []): void
    {
        $this->monolog->log($level, $message, $context);
    }

    /**
     * Create a child logger with a different channel.
     */
    public function withName(string $name): self
    {
        return new self($this->monolog->withName($name));
    }

    /**
     * Close all handlers.
     */
    public function close(): void
    {
        $this->monolog->close();
    }
}
