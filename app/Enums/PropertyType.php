<?php

namespace App\Enums;

enum PropertyType: string
{
    case Land = 'land';
    case House = 'house';
    case Apartment = 'apartment';
    case Commercial = 'commercial';
    case Agricultural = 'agricultural';
    case Other = 'other';
}
