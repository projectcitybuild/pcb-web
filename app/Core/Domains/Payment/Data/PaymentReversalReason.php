<?php

namespace App\Core\Domains\Payment\Data;

enum PaymentReversalReason: string
{
    case REFUNDED = 'refunded';
    case DISPUTED = 'disputed';
}
