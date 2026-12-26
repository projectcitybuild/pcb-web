<?php

namespace App\Http\Data\Admin\Manage\Donations;

use App\Domains\Donations\Data\ManualDonationAmount;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Models\Donation;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminDonationData extends Data
{
    /**
     * @param  int  $amount  In US cents
     * @param  float  $amount_aud  In Australian dollars, as staff enter it
     */
    public function __construct(
        public int $id,
        public ?int $account_id,
        public int $amount,
        public float $amount_aud,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        public Optional|AdminAccountData|null $account,
        public Optional|AdminPaymentData|null $payment,
    ) {}

    public static function fromModel(Donation $donation, bool $canViewEmail): self
    {
        return new self(
            id: $donation->id,
            account_id: $donation->account_id,
            amount: $donation->amount,
            amount_aud: ManualDonationAmount::toAustralianDollars($donation->amount),
            created_at: $donation->created_at,
            updated_at: $donation->updated_at,
            account: match (true) {
                ! $donation->relationLoaded('account') => Optional::create(),
                $donation->account === null => null,
                default => AdminAccountData::fromModel($donation->account, $canViewEmail),
            },
            payment: match (true) {
                ! $donation->relationLoaded('payment') => Optional::create(),
                $donation->payment === null => null,
                default => AdminPaymentData::fromModel($donation->payment),
            },
        );
    }
}
