@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear {{ $recipient->name }},</p>
            <p style="margin:0 0 14px 0;">We have received your inquiry for <strong>{{ $property->title ?? __('ui.unknown_property') }}</strong>.</p>
            <p style="margin:0 0 14px 0;">Our team will review your inquiry and get back to you shortly. You can track the status of your inquiry from your dashboard.</p>
        </td>
    </tr>
    <tr>
        <td style="padding:16px 0 0 0; background:#f3f4f6; border-radius:6px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td style="padding:14px 16px; font-size:14px; color:#252A28;">
                        <p style="margin:0 0 6px 0; font-weight:600; color:#123C32;">{{ trans('ui.email_label_property') }}</p>
                        <p style="margin:0;">{{ $property->title ?? __('ui.unknown_property') }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:14px 16px; font-size:14px; color:#252A28;">
                        <p style="margin:0 0 6px 0; font-weight:600; color:#123C32;">{{ trans('ui.email_label_status') }}</p>
                        <p style="margin:0; text-transform:uppercase;">{{ $inquiry->status }}</p>
                    </td>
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
                            {{ trans('ui.email_button_view_inquiry') }}
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
@endsection
