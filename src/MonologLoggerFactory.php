<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog;

use Larafony\Framework\Exceptions\Log\LoggerError;
use Larafony\Framework\Web\Config;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Processor\IntrospectionProcessor;
use Monolog\Processor\MemoryUsageProcessor;
use Monolog\Processor\WebProcessor;
use Psr\Log\LoggerInterface;

/**
 * Factory for creating MonologLogger instances from configuration.
 *
 * Reads the 'logging' configuration and creates appropriate Monolog handlers.
 * Compatible with the native LoggerFactory configuration format.
 *
 * Supported handlers:
 * - 'file': StreamHandler with optional rotation
 * - 'daily': RotatingFileHandler
 * - 'database': Delegates to Larafony's DatabaseHandler via LarafonyHandler
 *
 * Supported formatters:
 * - 'json': JsonFormatter
 * - 'text': LineFormatter (default)
 *
 * Example configuration:
 * ```php
 * return [
 *     'channels' => [
 *         [
 *             'handler' => 'daily',
 *             'path' => '/var/log/app.log',
 *             'formatter' => 'json',
 *             'max_days' => 14,
 *             'level' => 'debug',
 *         ],
 *     ],
 * ];
 * ```
 */
final class MonologLoggerFactory
{
    /**
     * Create a MonologLogger from configuration.
     *
     * @throws LoggerError When handler type is unknown
     */
    public static function create(string $channel = 'larafony'): LoggerInterface
    {
        $config = Config::get('logging');
        $logger = MonologLogger::create($channel);

        foreach ($config['channels'] as $settings) {
            $handler = self::createHandler($settings);
            $logger->pushHandler($handler);
        }

        return $logger;
    }

    /**
     * Create a handler from settings.
     *
     * @param array<string, mixed> $settings
     *
     * @throws LoggerError
     */
    private static function createHandler(array $settings): \Monolog\Handler\AbstractProcessingHandler
    {
        $level = self::parseLevel($settings['level'] ?? 'debug');
        $formatter = self::createFormatter($settings['formatter'] ?? 'text');

        $handler = match ($settings['handler']) {
            'file' => new StreamHandler(
                stream: $settings['path'],
                level: $level,
            ),
            'daily' => new RotatingFileHandler(
                filename: $settings['path'],
                maxFiles: $settings['max_days'] ?? 7,
                level: $level,
            ),
            'database' => self::createDatabaseHandler($level),
            default => throw new LoggerError("Unknown handler type: {$settings['handler']}")
        };

        $handler->setFormatter($formatter);

        return $handler;
    }

    /**
     * Create formatter based on type.
     */
    private static function createFormatter(string $type): \Monolog\Formatter\FormatterInterface
    {
        return match ($type) {
            'json' => new JsonFormatter(),
            default => new LineFormatter(
                format: "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
                dateFormat: 'Y-m-d H:i:s',
            ),
        };
    }

    /**
     * Parse log level string to Monolog Level.
     */
    private static function parseLevel(string $level): Level
    {
        return match (strtolower($level)) {
            'emergency' => Level::Emergency,
            'alert' => Level::Alert,
            'critical' => Level::Critical,
            'error' => Level::Error,
            'warning' => Level::Warning,
            'notice' => Level::Notice,
            'info' => Level::Info,
            default => Level::Debug,
        };
    }

    /**
     * Create a database handler that delegates to Larafony's DatabaseHandler.
     */
    private static function createDatabaseHandler(Level $level): \Larafony\Log\Monolog\Handlers\LarafonyHandler
    {
        $larafonyHandler = new \Larafony\Framework\Log\Handlers\DatabaseHandler();
        return new \Larafony\Log\Monolog\Handlers\LarafonyHandler($larafonyHandler, $level);
    }

    /**
     * Create a logger that writes to a single file.
     */
    public static function singleFile(
        string $path,
        string $channel = 'app',
        Level $level = Level::Debug,
    ): MonologLogger {
        $logger = MonologLogger::create($channel);
        $handler = new StreamHandler($path, $level);
        $handler->setFormatter(new LineFormatter(
            format: "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
            dateFormat: 'Y-m-d H:i:s',
        ));
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
     * Create a logger with daily rotating files.
     */
    public static function dailyRotating(
        string $path,
        string $channel = 'app',
        Level $level = Level::Debug,
        int $maxFiles = 14,
    ): MonologLogger {
        $logger = MonologLogger::create($channel);
        $handler = new RotatingFileHandler($path, $maxFiles, $level);
        $handler->setFormatter(new LineFormatter(
            format: "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n",
            dateFormat: 'Y-m-d H:i:s',
        ));
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
     * Create a logger with JSON output.
     */
    public static function jsonFile(
        string $path,
        string $channel = 'app',
        Level $level = Level::Debug,
    ): MonologLogger {
        $logger = MonologLogger::create($channel);
        $handler = new StreamHandler($path, $level);
        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
     * Create a logger for stderr output.
     */
    public static function stderr(
        string $channel = 'app',
        Level $level = Level::Debug,
    ): MonologLogger {
        $logger = MonologLogger::create($channel);
        $handler = new StreamHandler('php://stderr', $level);
        $handler->setFormatter(new LineFormatter(
            format: "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            dateFormat: 'H:i:s',
        ));
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
     * Create a logger with common processors.
     */
    public static function withProcessors(MonologLogger $logger): MonologLogger
    {
        return $logger
            ->pushProcessor(new IntrospectionProcessor(Level::Debug, ['Larafony\\Log\\Monolog\\']))
            ->pushProcessor(new MemoryUsageProcessor())
            ->pushProcessor(new WebProcessor());
    }

    /**
     * Create a stack of multiple handlers.
     *
     * @param array<\Monolog\Handler\HandlerInterface> $handlers
     */
    public static function stack(
        string $channel,
        array $handlers,
    ): MonologLogger {
        $logger = MonologLogger::create($channel);
        foreach ($handlers as $handler) {
            $logger->pushHandler($handler);
        }

        return $logger;
    }
}
