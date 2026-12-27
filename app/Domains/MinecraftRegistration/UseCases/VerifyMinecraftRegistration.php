<?php

namespace App\Domains\MinecraftRegistration\UseCases;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Utilities\SecureTokenGenerator;
use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftRegistration\Data\MinecraftRegistrationExpiredException;
use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCompleteNotification;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftRegistration;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VerifyMinecraftRegistration
{
    public function __construct(
        private readonly SecureTokenGenerator $tokenGenerator,
    ) {}

    /**
     * Completes a MinecraftRegistration by creating an Account,
     * MinecraftPlayer and emailing them onboarding instructions
     */
    public function execute(
        string $code,
        MinecraftUUID $minecraftUuid,
    ) {
        $registration = MinecraftRegistration::where('code', $code)
            ->whereUuid($minecraftUuid)
            ->firstOrFail();

        if ($registration->isExpired()) {
            throw new MinecraftRegistrationExpiredException($registration);
        }

        DB::beginTransaction();
        try {
            $account = $this->findAccount($registration->email)
                ?? Account::create([
                    'email' => $registration->email,
                    'activated' => true,
                    'username' => $this->generateUniqueUsername(initial: $registration->minecraft_alias),
                    // Intentionally random - we email them a "set a password" link afterwards
                    'password' => $this->tokenGenerator->make(),
                ]);

            if (! $account->activated) {
                // Anybody can sign up on the website with an email address that is not theirs, so a password that was
                // chosen before the address was verified must not work. The welcome email links to set a new one.
                $account->updatePassword($this->tokenGenerator->make());
                $account->activated = true;
                $account->save();
            }

            MinecraftPlayer::whereUuid($registration->minecraft_uuid)->upsert([
                'account_id' => $account->id,
                'uuid' => $registration->minecraft_uuid,
                'alias' => $registration->minecraft_alias,
            ], uniqueBy: ['uuid']);

            $registration->delete();

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }

        $account->notify(
            new MinecraftRegistrationCompleteNotification,
        );

        $player = MinecraftPlayer::whereUuid($registration->minecraft_uuid)->first();
        assert($player !== null);
        Log::debug('Dispatching MinecraftPlayerUpdated event for player id '.$player->id);
        MinecraftPlayerUpdated::dispatch($player);
    }

    /**
     * The database ignores accents, so it also finds accounts of people with a similar email address.
     */
    private function findAccount(string $email): ?Account
    {
        return Account::whereEmail($email)
            ->get()
            ->first(fn (Account $account): bool => Str::lower($account->email) === Str::lower($email));
    }

    private function generateUniqueUsername(string $initial): string
    {
        $username = $initial;
        $i = 1;
        while (Account::where('username', $username)->exists()) {
            $username = $initial.'_'.$i;
            $i++;
        }
        return $username;
    }
}
