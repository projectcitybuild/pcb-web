<?php

use App\Models\Audit;
use App\Models\Server;
use App\Models\ServerToken;

beforeEach(function () {
    config(['audit.console' => true]);
});

it('redacts server tokens in audit values', function () {
    $serverToken = ServerToken::factory()->create([
        'token' => 'sensitive-server-token',
    ]);

    $createdAudit = $serverToken->audits()->where('event', 'created')->firstOrFail();

    expect($createdAudit->new_values['token'])->toBe('[REDACTED]');
    expect($createdAudit->new_values)->not->toContain('sensitive-server-token');

    $serverToken->update(['token' => 'rotated-sensitive-server-token']);
    $updatedAudit = $serverToken->audits()->where('event', 'updated')->firstOrFail();

    expect($updatedAudit->old_values['token'])->toBe('[REDACTED]');
    expect($updatedAudit->new_values['token'])->toBe('[REDACTED]');
    expect($updatedAudit->old_values)->not->toContain('sensitive-server-token');
    expect($updatedAudit->new_values)->not->toContain('rotated-sensitive-server-token');
});

it('resolves server changes in the audit to the linked servers', function () {
    $oldServer = Server::factory()->create();
    $newServer = Server::factory()->create();
    $serverToken = ServerToken::factory()->create(['server_id' => $oldServer->id]);

    $serverToken->update(['server_id' => $newServer->id]);

    $audit = Audit::query()
        ->where('auditable_type', $serverToken->getMorphClass())
        ->where('auditable_id', $serverToken->id)
        ->where('event', 'updated')
        ->firstOrFail();
    $serverChange = $audit->processed_changes['server_id'];
    expect($serverChange->getOldValue()->is($oldServer))->toBeTrue()
        ->and($serverChange->getNewValue()->is($newServer))->toBeTrue();
});

it('links activity entries to the server token edit page using its description', function () {
    $serverToken = ServerToken::factory()->create(['description' => 'Survival server token']);

    expect($serverToken->getActivitySubjectName())->toBe('Survival server token')
        ->and($serverToken->getActivitySubjectLink())->toEndWith('/manage/server-tokens/'.$serverToken->id.'/edit');
});
