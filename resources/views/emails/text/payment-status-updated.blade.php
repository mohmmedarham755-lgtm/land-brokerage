Dear {{ $recipient->name }},

The status of your payment {{ $payment->reference_number }} has been updated.

Amount: {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
Status: {{ $payment->status }}

View your payment: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
