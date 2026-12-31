Dear {{ $recipient->name }},

The status of your sell request for {{ $sellRequest->property_address }} has been updated.

Status: {{ $sellRequest->status }}

View your sell request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
