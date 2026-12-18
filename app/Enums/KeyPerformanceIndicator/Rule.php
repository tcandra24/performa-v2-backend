<?php

namespace App\Enums\KeyPerformanceIndicator;

enum Rule: string
{
    case Percent = 'percent';
    case Boolean = 'boolean';
    case General = 'general';
}
