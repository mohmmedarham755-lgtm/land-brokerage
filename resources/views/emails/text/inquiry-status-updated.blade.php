Dear {{ $recipient->name }},

The status of your inquiry for {{ $property->title ?? trans('ui.unknown_property') }} has been updated.

Previous status: {{ $oldStatus }}
Current status: {{ $inquiry->status }}

View your inquiry: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
