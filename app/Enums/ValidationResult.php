<?php

namespace App\Enums;

enum ValidationResult: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case AlreadyUsed = 'already_used';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Unauthorized = 'unauthorized';
}
