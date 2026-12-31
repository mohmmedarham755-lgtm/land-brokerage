Dear Admin,

A new inquiry has been submitted for {{ $property->title ?? trans('ui.unknown_property') }}.

Customer: {{ $customer->name ?? trans('ui.not_available') }}
Message: {{ $inquiry->message }}

View inquiry: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
