Dear Admin,

A new site visit request has been submitted for {{ $property->title ?? trans('ui.unknown_property') }}.

Customer: {{ $customer->name ?? trans('ui.not_available') }}
Requested at: {{ $siteVisit->requested_at?->format('M d, Y · H:i') ?? trans('ui.not_available') }}

View site visit: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
