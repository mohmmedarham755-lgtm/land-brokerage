Dear {{ $recipient->name }},

Your site visit request for {{ $property->title ?? trans('ui.unknown_property') }} has been received.

Property: {{ $property->title ?? trans('ui.unknown_property') }}
Requested at: {{ $siteVisit->requested_at?->format('M d, Y · H:i') ?? trans('ui.not_available') }}
Status: {{ $siteVisit->status }}

View your site visit: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
