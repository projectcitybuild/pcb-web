<?php

namespace Tests\Unit\App\Core\Domains\Auditing\Changes;

use App\Core\Domains\Auditing\Changes\RelationshipChange;
use App\Core\Domains\Auditing\Changes\Tokens\NotInAudit;
use App\Core\Domains\Auditing\DummyLinkable;

it('resolves old and new foreign keys to their models', function () {
    $change = new RelationshipChange(DummyLinkable::class);

    $change->setValues(1, 2);

    expect($change->getOldValue()->getFakeId())->toBe(1);
    expect($change->getNewValue()->getFakeId())->toBe(2);
});

it('keeps a not-in-audit old value without looking it up', function () {
    $change = new RelationshipChange(DummyLinkable::class);

    $change->setValues(new NotInAudit, 2);

    expect($change->getOldValue())->toBeInstanceOf(NotInAudit::class);
    expect($change->getNewValue()->getFakeId())->toBe(2);
});

it('keeps a cleared foreign key as null without looking it up', function () {
    $change = new RelationshipChange(DummyLinkable::class);

    $change->setValues(1, null);

    expect($change->getOldValue()->getFakeId())->toBe(1);
    expect($change->getNewValue())->toBeNull();
});
