Dear {{ $recipient->name }},

We have received your buy request. Our team will review your requirements and match you with suitable properties.

Status: {{ $buyRequest->status }}
@if ($buyRequest->budget_min)
Budget: {{ $buyRequest->currency }} {{ number_format((float) $buyRequest->budget_min, 2) }}
@endif

View your buy request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
