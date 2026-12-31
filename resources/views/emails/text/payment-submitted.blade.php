Dear {{ $recipient->name }},

Thank you for your payment of {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}. Your payment has been received and is being processed.

Reference number: {{ $payment->reference_number }}
Status: {{ $payment->status }}

View your payment: {{ $appUrl }}

© {{ $year }} {{ $appName }}. All rights reserved.
{{ $appUrl }}
