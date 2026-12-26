<?php

use App\Http\Filters\EqualFilter;
use App\Models\Account;
use Illuminate\Support\Facades\Pipeline;

function runEqualFilterPipeline(EqualFilter $filter): array
{
    return Pipeline::send(Account::query())
        ->through([$filter])
        ->thenReturn()
        ->orderBy('id')
        ->pluck('id')
        ->all();
}

it('keeps only records whose column equals the value', function () {
    Account::factory()->unactivated()->create();
    $activated = Account::factory()->create();

    expect(runEqualFilterPipeline(new EqualFilter('activated', '1')))->toBe([$activated->id]);
});

it('keeps records matching a falsy value', function () {
    $unactivated = Account::factory()->unactivated()->create();
    Account::factory()->create();

    expect(runEqualFilterPipeline(new EqualFilter('activated', '0')))->toBe([$unactivated->id]);
});

it('leaves the query unfiltered when the value is null', function () {
    $unactivated = Account::factory()->unactivated()->create();
    $activated = Account::factory()->create();

    expect(runEqualFilterPipeline(new EqualFilter('activated', null)))->toBe([$unactivated->id, $activated->id]);
});
