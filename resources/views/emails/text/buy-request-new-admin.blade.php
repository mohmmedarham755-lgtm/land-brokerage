Dear Admin,

A new buy request has been submitted by {{ $customer->name ?? trans('ui.not_available') }}.

Budget: {{ $buyRequest->currency ?? 'LKR' }} {{ number_format((float) ($buyRequest->budget_min ?? 0), 2) }}
Status: {{ $buyRequest->status }}

View buy request: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
