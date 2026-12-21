<?php

namespace Tests\Unit\App\Core\Domains\Auditing\Changes;

use App\Core\Domains\Auditing\Changes\Change;
use App\Core\Domains\Auditing\Changes\Tokens\NotInAudit;

it('keeps old and new values unprocessed', function (mixed $old, mixed $new) {
    $change = (new Change)->setValues($old, $new);

    expect($change->getOldValue())->toBe($old);
    expect($change->getNewValue())->toBe($new);
})->with([
    'string' => ['foo', 'bar'],
    'integer' => [1, 3],
    'decimal' => [0.3, 0.7],
    'null' => [null, 'set'],
]);

it('keeps a not-in-audit old value as the marker rather than a blank', function () {
    $marker = new NotInAudit;

    $change = (new Change)->setValues($marker, 'created');

    expect($change->getOldValue())->toBe($marker);
    expect($change->getNewValue())->toBe('created');
});
