<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\StringInput;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(function () {
    $this->reportedExceptions = [];

    app(ExceptionHandler::class)->reportable(function (Throwable $exception): bool {
        $this->reportedExceptions[] = $exception;

        return false;
    });

    Artisan::command('test:console-input {name}', function () {
        throw new LogicException('Command is broken');
    });
});

it('does not report mistyped artisan commands', function (string $input, string $expectedOutput) {
    $output = new BufferedOutput;

    $exitCode = app(Kernel::class)->handle(new StringInput($input), $output);

    expect($exitCode)->toBe(1)
        ->and($output->fetch())->toContain($expectedOutput)
        ->and($this->reportedExceptions)->toBe([]);
})->with([
    'unknown command' => ['unknowncommand --no-interaction', 'is not defined'],
    'unknown namespace' => ['unknown:command --no-interaction', 'no commands defined'],
    'missing argument' => ['test:console-input', 'Not enough arguments'],
    'too many arguments' => ['test:console-input one two', 'arguments'],
    'unknown option' => ['test:console-input one --unknown', 'option does not exist'],
]);

it('still reports exceptions thrown while an artisan command runs', function () {
    app(Kernel::class)->handle(new StringInput('test:console-input one'), new BufferedOutput);

    expect($this->reportedExceptions)->toHaveCount(1)
        ->and($this->reportedExceptions[0])->toBeInstanceOf(LogicException::class);
});
