Dear {{ $recipient->name }},

We have received your inquiry for {{ $property->title ?? trans('ui.unknown_property') }}.

Our team will review your inquiry and get back to you shortly. You can track the status of your inquiry from your dashboard.

Property: {{ $property->title ?? trans('ui.unknown_property') }}
Status: {{ $inquiry->status }}

View your inquiry: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
