<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Interested = 'interested';
    case Negotiation = 'negotiation';
    case Converted = 'converted';
    case Rejected = 'rejected';
    case Closed = 'closed';
}
