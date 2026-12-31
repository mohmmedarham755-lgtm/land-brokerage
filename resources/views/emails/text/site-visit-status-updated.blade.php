Dear {{ $recipient->name }},

The status of your site visit for {{ $property->title ?? trans('ui.unknown_property') }} has been updated.

Status: {{ $siteVisit->status }}
@if ($siteVisit->notes)
Notes: {{ $siteVisit->notes }}
@endif

View your site visit: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
