<?php

namespace App\Domains\Cosmetics\UseCases;

use App\Domains\Cosmetics\CosmeticId;
use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Cosmetics\Exceptions\InvalidCosmeticException;
use App\Models\Account;
use App\Models\Cosmetic;
use App\Models\CosmeticRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SaveCosmeticDraft
{
    /**
     * Saves how a cosmetic will look once it's published. Creates the cosmetic if the key is new.
     *
     * @param  array<string, mixed>  $settings
     *
     * @throws InvalidCosmeticException
     */
    public function execute(string $key, string $name, array $settings, ?Account $author): CosmeticRevision
    {
        $slot = CosmeticSlot::fromCosmeticId($key);
        InvalidCosmeticException::throwIfInvalid(Validator::make(['key' => $key, 'name' => $name], [
            'key' => ['required', 'regex:'.CosmeticId::PATTERN, Rule::prohibitedIf($slot === null)],
            'name' => ['required', 'max:50', 'not_regex:/[\p{Cc}§]/u'],
        ]));
        $slot->validate($settings);

        return DB::transaction(function () use ($key, $name, $settings, $author): CosmeticRevision {
            Cosmetic::query()->insertOrIgnore([
                'key' => $key,
                'sort_order' => Cosmetic::max('sort_order') + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $cosmetic = Cosmetic::where('key', $key)->lockForUpdate()->sole();

            $latest = $cosmetic->latestRevision()->first();
            $draft = $latest !== null && $latest->published_at === null
                ? $latest
                : new CosmeticRevision(['cosmetic_id' => $cosmetic->id, 'number' => ($latest->number ?? 0) + 1]);
            $draft->fill([
                'name' => $name,
                'schema_version' => CosmeticSlot::SCHEMA_VERSION,
                'settings' => $settings,
                'author_account_id' => $author?->id,
            ])->save();

            return $draft;
        });
    }
}
