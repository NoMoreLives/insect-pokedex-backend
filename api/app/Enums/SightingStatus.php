<?php

namespace App\Enums;

enum SightingStatus: string
{
    case Pending = 'pending';
    case Identified = 'identified';
    case Unidentified = 'unidentified';
    case Failed = 'failed';
}
