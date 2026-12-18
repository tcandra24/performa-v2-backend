<?php

namespace App\Enums\KeyPerformanceIndicator;

enum Status: string
{
    case Draft = 'draft';
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
