<?php

namespace App\Enums;

enum SlotSource: string
{
    case Manual = 'manual';
    case Generated = 'generated';
    case Imported = 'imported';
}
