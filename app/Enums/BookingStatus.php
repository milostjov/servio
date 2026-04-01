<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Draft = 'draft';
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Expired = 'expired';
    case Canceled = 'canceled';
    case Completed = 'completed';
}
