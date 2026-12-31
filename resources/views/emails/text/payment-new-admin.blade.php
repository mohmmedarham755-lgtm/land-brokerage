Dear Admin,

A new payment has been submitted by {{ $customer->name ?? trans('ui.not_available') }} for {{ $payment->reference_number }}.

Amount: {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
Status: {{ $payment->status }}

View payment: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
