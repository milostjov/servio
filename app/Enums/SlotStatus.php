<?php

namespace App\Enums;

enum SlotStatus: string
{
    case Available = 'available';
    case Full = 'full';
    case Blocked = 'blocked';
    case Expired = 'expired';
}
