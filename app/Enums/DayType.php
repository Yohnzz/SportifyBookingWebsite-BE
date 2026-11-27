<?php

namespace App\Enums;

enum DayType: string
{
    case All = 'all';
    case Weekday = 'weekday';
    case Weekend = 'weekend';
}
