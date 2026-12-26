<?php

use App\Core\Support\Laravel\Logging\SentryLoggerFactory;
use Monolog\Handler\HandlerInterface;
use Monolog\Level;
use Monolog\LogRecord;
use Sentry\Monolog\BreadcrumbHandler;
use Sentry\Monolog\Handler;

function sentryLogRecord(Level $level): LogRecord
{
    return new LogRecord(new DateTimeImmutable, 'sentry', $level, 'message');
}

it('records info logs as Sentry breadcrumbs and reports errors to Sentry when a DSN is configured', function () {
    $logger = (new SentryLoggerFactory)(['dsn' => 'https://public@sentry.example.test/1']);

    $handlers = collect($logger->getHandlers())->keyBy(fn (HandlerInterface $handler): string => $handler::class);

    expect($logger->getName())->toBe('sentry')
        ->and($handlers->keys()->all())->toEqualCanonicalizing([BreadcrumbHandler::class, Handler::class])
        ->and($handlers[BreadcrumbHandler::class]->isHandling(sentryLogRecord(Level::Debug)))->toBeFalse()
        ->and($handlers[BreadcrumbHandler::class]->isHandling(sentryLogRecord(Level::Info)))->toBeTrue()
        ->and($handlers[Handler::class]->isHandling(sentryLogRecord(Level::Warning)))->toBeFalse()
        ->and($handlers[Handler::class]->isHandling(sentryLogRecord(Level::Error)))->toBeTrue();
});

it('sends nothing to Sentry when no DSN is configured', function (array $config) {
    $logger = (new SentryLoggerFactory)($config);

    expect($logger->getHandlers())->toBe([]);
})->with([
    'missing DSN' => [[]],
    'empty DSN' => [['dsn' => '']],
    'null DSN' => [['dsn' => null]],
]);
