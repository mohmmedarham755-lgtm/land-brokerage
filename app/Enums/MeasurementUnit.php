<?php

namespace App\Enums;

enum MeasurementUnit: string
{
    case Perches = 'perches';
    case Acres = 'acres';
    case SquareFeet = 'square_feet';
    case SquareMeters = 'square_meters';
}
