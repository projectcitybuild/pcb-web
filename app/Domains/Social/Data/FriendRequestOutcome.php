<?php

namespace App\Domains\Social\Data;

enum FriendRequestOutcome: string
{
    /** A new friend request was sent */
    case SENT = 'sent';

    /** The other player had already sent a request, so the two are now friends */
    case ACCEPTED = 'accepted';
}
