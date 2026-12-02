<?php

declare(strict_types=1);

namespace Larafony\Log\Monolog\ServiceProviders;

use Larafony\Framework\Container\Contracts\ContainerContract;
use Larafony\Framework\Container\ServiceProvider;
use Larafony\Log\Monolog\MonologLoggerFactory;
use Psr\Log\LoggerInterface;

/**
 * Service provider for Monolog logging integration.
 *
 * Registers MonologLogger as the PSR-3 LoggerInterface implementation,
 * replacing Larafony's default Logger with Monolog.
 *
 * This provider reads configuration from the 'logging' config key,
 * supporting the same channel configuration as the native LogServiceProvider.
 */
class MonologServiceProvider extends ServiceProvider
{
    public function boot(ContainerContract $container): void
    {
        parent::boot($container);
        $logger = MonologLoggerFactory::create();
        $container->set(LoggerInterface::class, $logger);
    }
}
