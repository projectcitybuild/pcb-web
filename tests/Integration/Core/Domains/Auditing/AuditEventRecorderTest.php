<?php

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Core\Domains\Auditing\Causers\SystemCauser;
use App\Core\Domains\Auditing\Causers\SystemCauseResolver;
use App\Models\Account;
use App\Models\Audit;
use App\Models\Server;

beforeEach(function () {
    config(['audit.console' => true]);
});

it('records a manual audit event with its actor and safe changes', function () {
    $actor = Account::factory()->create();
    $subject = Server::factory()->create();

    $this->actingAs($actor);
    $audit = app(AuditEventRecorder::class)->record(
        subject: $subject,
        event: 'manually approved',
        oldValues: ['status' => 'pending'],
        newValues: ['status' => 'approved'],
    );

    expect($audit)->toBeInstanceOf(Audit::class);
    expect($audit->event)->toBe('manually approved');
    expect($audit->auditable_type)->toBe($subject->getMorphClass());
    expect($audit->auditable_id)->toBe($subject->getKey());
    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->user_type)->toBe($actor->getMorphClass());
    expect($audit->old_values)->toBe(['status' => 'pending']);
    expect($audit->new_values)->toBe(['status' => 'approved']);
    expect($audit->tags)->toBeNull();
    $this->assertModelExists($audit);
});

it('records an event without an actor when nobody is signed in', function () {
    $subject = Server::factory()->create();

    $audit = app(AuditEventRecorder::class)->record(subject: $subject, event: 'expired');

    expect($audit->user_id)->toBeNull();
    expect($audit->user_type)->toBeNull();
    expect($audit->old_values)->toBe([]);
    expect($audit->new_values)->toBe([]);
});

it('tags events recorded on behalf of a system process, even with console auditing disabled', function () {
    config(['audit.console' => false]);
    $subject = Server::factory()->create();

    $audit = SystemCauseResolver::runAs(
        SystemCauser::PERK_EXPIRY,
        fn () => app(AuditEventRecorder::class)->record(subject: $subject, event: 'expired'),
    );

    expect($audit->tags)->toBe('Perk Expiry');
    $this->assertModelExists($audit);
});

it('respects disabled auditing configuration', function () {
    config(['audit.enabled' => false]);
    $subject = Server::factory()->create();

    $audit = app(AuditEventRecorder::class)->record(
        subject: $subject,
        event: 'manually approved',
        newValues: ['status' => 'approved'],
    );

    expect($audit)->toBeNull();
    expect(Audit::where('auditable_id', $subject->getKey())->exists())->toBeFalse();
});

it('respects disabled console auditing configuration', function () {
    config(['audit.console' => false]);
    $subject = Server::factory()->create();

    $audit = app(AuditEventRecorder::class)->record(
        subject: $subject,
        event: 'manually approved',
        newValues: ['status' => 'approved'],
    );

    expect($audit)->toBeNull();
    expect(Audit::where('auditable_id', $subject->getKey())->exists())->toBeFalse();
});
