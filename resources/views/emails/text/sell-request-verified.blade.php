Dear {{ $recipient->name }},

Great news! Your sell request for {{ $sellRequest->property_address }} has been verified.
@if ($verifier)
Verified by: {{ $verifier->name }}
@endif

Your property is now ready to be listed and matched with interested buyers.

View your sell request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
