<?php

it('restores the original config value on teardown after several changes', function () {
    $originalName = config('app.name');

    $this->setTemporaryConfig('app.name', 'First temporary name');
    $this->setTemporaryConfig('app.name', 'Second temporary name');
    expect(config('app.name'))->toBe('Second temporary name');

    $this->tearDownTemporaryConfig();

    expect(config('app.name'))->toBe($originalName);
});
