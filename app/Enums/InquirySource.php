<?php

namespace App\Enums;

enum InquirySource: string
{
    case Website = 'website';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Referral = 'referral';
}
