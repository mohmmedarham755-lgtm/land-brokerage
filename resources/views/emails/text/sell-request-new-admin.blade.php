Dear Admin,

A new sell request has been submitted by {{ $customer->name ?? trans('ui.not_available') }} for {{ $sellRequest->property_address }}.

Expected price: {{ $sellRequest->currency ?? 'LKR' }} {{ number_format((float) $sellRequest->expected_price, 2) }}
Verification status: {{ $sellRequest->verification_status }}

View sell request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
