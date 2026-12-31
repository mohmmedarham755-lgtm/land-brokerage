Dear {{ $recipient->name }},

We have received your sell request for {{ $sellRequest->property_address }}. Our team will review and verify your property details.

Status: {{ $sellRequest->status }}
Verification status: {{ $sellRequest->verification_status }}

View your sell request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
