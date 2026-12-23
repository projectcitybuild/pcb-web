<?php

namespace Tests\Unit\App\Core\Domains\Auditing;

use App\Core\Domains\Auditing\AuditAttributes;
use App\Core\Domains\Auditing\Changes\ArrayChange;
use App\Core\Domains\Auditing\Changes\BooleanChange;
use App\Core\Domains\Auditing\Changes\Change;

it('falls back to a plain change for an attribute that was not configured', function () {
    $attrs = AuditAttributes::build()->addArray('foo');

    expect($attrs->getChangeType('bar'))->toBeInstanceOf(Change::class)
        ->not->toBeInstanceOf(ArrayChange::class);
});

it('uses the type of the last declaration when an attribute is declared twice', function () {
    $attrs = AuditAttributes::build()
        ->add('foo')
        ->addBoolean('foo');

    expect($attrs->getAttributeNames())->toBe(['foo']);
    expect($attrs->getChangeType('foo'))->toBeInstanceOf(BooleanChange::class);
});
