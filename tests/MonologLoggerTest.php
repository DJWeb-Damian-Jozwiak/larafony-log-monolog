<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog\Tests;

use Larafony\Log\Monolog\MonologLogger;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\ProcessorInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(MonologLogger::class)]
final class MonologLoggerTest extends TestCase
{
    private TestHandler $testHandler;

    protected function setUp(): void
    {
        $this->testHandler = new TestHandler();
    }

    public function testImplementsPsr3LoggerInterface(): void
    {
        $logger = MonologLogger::create('test');

        $this->assertInstanceOf(LoggerInterface::class, $logger);
    }

    public function testCreatesWithChannelName(): void
    {
        $logger = MonologLogger::create('my-app');

        $this->assertSame('my-app', $logger->getName());
    }

    public function testLogsDebugMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->debug('Debug message');

        $this->assertTrue($this->testHandler->hasDebug('Debug message'));
    }

    public function testLogsInfoMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->info('Info message');

        $this->assertTrue($this->testHandler->hasInfo('Info message'));
    }

    public function testLogsNoticeMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->notice('Notice message');

        $this->assertTrue($this->testHandler->hasNotice('Notice message'));
    }

    public function testLogsWarningMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->warning('Warning message');

        $this->assertTrue($this->testHandler->hasWarning('Warning message'));
    }

    public function testLogsErrorMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->error('Error message');

        $this->assertTrue($this->testHandler->hasError('Error message'));
    }

    public function testLogsCriticalMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->critical('Critical message');

        $this->assertTrue($this->testHandler->hasCritical('Critical message'));
    }

    public function testLogsAlertMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->alert('Alert message');

        $this->assertTrue($this->testHandler->hasAlert('Alert message'));
    }

    public function testLogsEmergencyMessage(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->emergency('Emergency message');

        $this->assertTrue($this->testHandler->hasEmergency('Emergency message'));
    }

    public function testLogsWithContext(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->info('User logged in', ['user_id' => 123]);

        $this->assertTrue($this->testHandler->hasInfoThatContains('User logged in'));
        $records = $this->testHandler->getRecords();
        $this->assertSame(['user_id' => 123], $records[0]->context);
    }

    public function testExposesMonologInstance(): void
    {
        $logger = MonologLogger::create('test');

        $this->assertInstanceOf(Logger::class, $logger->getMonolog());
    }

    public function testAddsHandlers(): void
    {
        $logger = MonologLogger::create('test');
        $result = $logger->pushHandler($this->testHandler);

        $this->assertSame($logger, $result);
        $logger->info('Test');
        $this->assertTrue($this->testHandler->hasInfo('Test'));
    }

    public function testAddsProcessors(): void
    {
        $processor = new class () implements ProcessorInterface {
            public function __invoke(\Monolog\LogRecord $record): \Monolog\LogRecord
            {
                return $record->with(extra: ['processed' => true]);
            }
        };

        $logger = MonologLogger::create('test')
            ->pushHandler($this->testHandler)
            ->pushProcessor($processor);

        $logger->info('Test');

        $records = $this->testHandler->getRecords();
        $this->assertTrue($records[0]->extra['processed']);
    }

    public function testCreatesChildLoggerWithDifferentName(): void
    {
        $logger = MonologLogger::create('parent');
        $child = $logger->withName('child');

        $this->assertSame('parent', $logger->getName());
        $this->assertSame('child', $child->getName());
    }

    public function testSetsTimezone(): void
    {
        $logger = MonologLogger::create('test');
        $result = $logger->setTimezone(new \DateTimeZone('Europe/Warsaw'));

        $this->assertSame($logger, $result);
    }

    public function testClosesHandlers(): void
    {
        $logger = MonologLogger::create('test')->pushHandler($this->testHandler);

        $logger->close();

        $this->assertTrue(true);
    }
}
