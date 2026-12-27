<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string DELETED_NAME = 'Deleted account';

    /**
     * Accounts that were scrubbed earlier left the email address of ban appeals that were sent while signed out, and
     * the notes of builder rank applications, in the audits.
     */
    public function up(): void
    {
        $this->redact(
            type: 'ban_appeal',
            subjects: DB::table('minecraft_ban_appeals')->where('email', self::DELETED_NAME),
            key: 'email',
        );
        $this->redact(
            type: 'builder_rank_application',
            subjects: DB::table('minecraft_builder_rank_applications')->where('minecraft_alias', self::DELETED_NAME),
            key: 'additional_notes',
        );
    }

    /**
     * The removed details cannot be restored.
     */
    public function down(): void {}

    private function redact(string $type, Builder $subjects, string $key): void
    {
        DB::table('audits')
            ->where('auditable_type', $type)
            ->whereIn('auditable_id', $subjects->select('id'))
            ->eachById(function (object $audit) use ($key): void {
                $changes = [
                    'old_values' => $this->redactValues($audit->old_values, $key),
                    'new_values' => $this->redactValues($audit->new_values, $key),
                ];
                // Staff who changed the record keep their own connection details
                if ($audit->user_id === null) {
                    $changes += ['url' => null, 'ip_address' => null, 'user_agent' => null];
                }

                DB::table('audits')->where('id', $audit->id)->update($changes);
            });
    }

    private function redactValues(?string $json, string $key): ?string
    {
        $values = json_decode($json ?? '', associative: true);
        if (! isset($values[$key])) {
            return $json;
        }

        return json_encode([...$values, $key => self::DELETED_NAME], JSON_THROW_ON_ERROR);
    }
};
