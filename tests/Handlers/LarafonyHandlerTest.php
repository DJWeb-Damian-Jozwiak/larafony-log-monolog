<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog\Tests\Handlers;

use Larafony\Framework\Enums\Log\LogLevel;
use Larafony\Framework\Log\Contracts\HandlerContract;
use Larafony\Framework\Log\Message;
use Larafony\Log\Monolog\Handlers\LarafonyHandler;
use Monolog\Level;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LarafonyHandler::class)]
final class LarafonyHandlerTest extends TestCase
{
    public function testDelegatesToLarafonyHandler(): void
    {
        $receivedMessage = null;

        $larafonyHandler = new class ($receivedMessage) implements HandlerContract {
            public function __construct(private ?Message &$receivedMessage)
            {
            }

            public function handle(Message $message): void
            {
                $this->receivedMessage = $message;
            }
        };

        $handler = new LarafonyHandler($larafonyHandler);
        $logger = new Logger('test', [$handler]);

        $logger->error('Test error', ['key' => 'value']);

        $this->assertNotNull($receivedMessage);
        $this->assertSame('Test error', $receivedMessage->message);
        $this->assertSame(LogLevel::ERROR, $receivedMessage->level);
    }

    public function testMapsAllLogLevelsCorrectly(): void
    {
        $messages = [];

        $larafonyHandler = new class ($messages) implements HandlerContract {
            public function __construct(private array &$messages)
            {
            }

            public function handle(Message $message): void
            {
                $this->messages[] = $message;
            }
        };

        $handler = new LarafonyHandler($larafonyHandler);
        $logger = new Logger('test', [$handler]);

        $logger->debug('debug');
        $logger->info('info');
        $logger->notice('notice');
        $logger->warning('warning');
        $logger->error('error');
        $logger->critical('critical');
        $logger->alert('alert');
        $logger->emergency('emergency');

        $this->assertCount(8, $messages);
        $this->assertSame(LogLevel::DEBUG, $messages[0]->level);
        $this->assertSame(LogLevel::INFO, $messages[1]->level);
        $this->assertSame(LogLevel::NOTICE, $messages[2]->level);
        $this->assertSame(LogLevel::WARNING, $messages[3]->level);
        $this->assertSame(LogLevel::ERROR, $messages[4]->level);
        $this->assertSame(LogLevel::CRITICAL, $messages[5]->level);
        $this->assertSame(LogLevel::ALERT, $messages[6]->level);
        $this->assertSame(LogLevel::EMERGENCY, $messages[7]->level);
    }

    public function testRespectsLevelThreshold(): void
    {
        $messages = [];

        $larafonyHandler = new class ($messages) implements HandlerContract {
            public function __construct(private array &$messages)
            {
            }

            public function handle(Message $message): void
            {
                $this->messages[] = $message;
            }
        };

        $handler = new LarafonyHandler($larafonyHandler, Level::Warning);
        $logger = new Logger('test', [$handler]);

        $logger->debug('debug');
        $logger->info('info');
        $logger->warning('warning');
        $logger->error('error');

        $this->assertCount(2, $messages);
        $this->assertSame('warning', $messages[0]->message);
        $this->assertSame('error', $messages[1]->message);
    }
}
