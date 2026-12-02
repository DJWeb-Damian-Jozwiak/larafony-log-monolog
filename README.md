# Larafony Monolog Bridge

This package provides integration between Larafony Framework and [Monolog](https://seldaek.github.io/monolog/) - the most popular PHP logging library.

## Installation

```bash
composer require larafony/log-monolog
```

## Usage

Register the service provider in your `bootstrap.php`:

```php
use Larafony\Log\Monolog\ServiceProviders\MonologServiceProvider;

$app->withServiceProviders([
    MonologServiceProvider::class
]);
```

### Configuration

Create `config/logging.php`:

```php
return [
    'default' => 'stack',

    'channels' => [
        'stack' => [
            'driver' => 'stack',
            'channels' => ['daily', 'slack'],
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/app.log'),
            'level' => 'debug',
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/app.log'),
            'level' => 'debug',
            'days' => 14,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'level' => 'critical',
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => 'debug',
        ],
    ],
];
```

### Basic operations

```php
use Psr\Log\LoggerInterface;
use Larafony\Framework\Web\Application;
use Larafony\Framework\Web\Controller;
use Larafony\Framework\Routing\Advanced\Attributes\Route;
use Larafony\Framework\Http\Factories\ResponseFactory;

final class OrderController extends Controller
{
    #[Route('/orders/{id}', methods: ['POST'])]
    public function process(LoggerInterface $logger, int $id): \Psr\Http\Message\ResponseInterface
    {
        $logger->info('Processing order', ['order_id' => $id]);

        try {
            // Process order...
            $logger->debug('Order validated successfully');

            return ResponseFactory::createJsonResponse(['status' => 'completed']);
        } catch (\Exception $e) {
            $logger->error('Order processing failed', [
                'order_id' => $id,
                'error' => $e->getMessage()
            ]);

            return new ResponseFactory()->reateJsonResponse(['error' => 'Failed'], 500);
        }
    }
}
```

### Multiple Channels

```php
use Larafony\Log\Monolog\MonologManager;

$manager = $container->get(MonologManager::class);

// Log to specific channel
$manager->channel('slack')->critical('Server down!');
$manager->channel('daily')->info('Daily report generated');

// Log to multiple channels
$manager->stack(['daily', 'slack'])->alert('Security breach detected');
```

### Contextual Logging

```php
// Add context to all subsequent logs
$logger->withContext(['request_id' => $requestId]);

$logger->info('Processing started');  // includes request_id
$logger->info('Processing complete'); // includes request_id
```

## Features

- **PSR-3 compatible** - Implements `LoggerInterface`
- **Multiple channels** - Log to different destinations
- **Stack channels** - Combine multiple channels
- **Daily rotation** - Automatic log file rotation
- **Handlers** - File, Slack, Syslog, Email, and more
- **Formatters** - JSON, Line, HTML formats
- **Processors** - Add extra context automatically

## Available Handlers

- **StreamHandler** - Log to files
- **RotatingFileHandler** - Daily log rotation
- **SlackWebhookHandler** - Send to Slack
- **SyslogHandler** - System log
- **NativeMailerHandler** - Send via email
- **RedisHandler** - Log to Redis
- Many more via Monolog ecosystem

## Why use this bridge?

While Larafony includes a built-in PSR-3 logger, Monolog offers:

- 50+ handlers for different log destinations
- Processors to enrich log data automatically
- Formatters for various output formats
- Industry-standard logging solution
- Active maintenance and community support

## Learn How It's Built - From Scratch

Interested in **how Larafony is built step by step?**

Check out my full PHP 8.5 course, where I explain everything from architecture to implementation - no magic, just clean code.

Get it now at [masterphp.eu](https://masterphp.eu)

## License

MIT License. Larafony-log-monolog is open-sourced software licensed under the [MIT license](https://opensource.org/license/MIT).
