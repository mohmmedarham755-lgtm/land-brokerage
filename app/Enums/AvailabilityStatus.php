<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Rented = 'rented';
    case Unavailable = 'unavailable';
}
