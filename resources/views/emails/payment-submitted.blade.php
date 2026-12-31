@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear {{ $recipient->name }},</p>
            <p style="margin:0 0 14px 0;">Thank you for your payment of <strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong>. Your payment has been received and is being processed.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td style="padding:8px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_reference_number') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px; font-weight:600;">{{ $payment->reference_number }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_status') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px; font-weight:600; color:#123C32; text-transform:uppercase;">{{ $payment->status }}</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td align="center" style="padding:26px 0;">
            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td align="center" bgcolor="#123C32" style="border-radius:6px;">
                        <a href="{{ $appUrl }}" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:6px;">
                            {{ trans('ui.email_button_view_payment') }}
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
@endsection
