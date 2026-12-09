<?php

namespace App\Enums;

/**
 * Where an accounting firm's request to link a business stands. "Expired" is
 * not stored: it is a pending request whose link has run out.
 */
enum LinkRequestStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
}
