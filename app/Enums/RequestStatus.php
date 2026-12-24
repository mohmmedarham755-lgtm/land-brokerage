<?php

namespace App\Enums;

enum RequestStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Matched = 'matched';
    case Closed = 'closed';
    case Rejected = 'rejected';
}
