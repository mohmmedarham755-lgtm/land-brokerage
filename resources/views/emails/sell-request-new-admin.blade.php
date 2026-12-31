@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear Admin,</p>
            <p style="margin:0 0 14px 0;">A new sell request has been submitted by <strong>{{ $customer->name ?? __('ui.not_available') }}</strong> for <strong>{{ $sellRequest->property_address }}</strong>.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td style="padding:8px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_expected_price') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px;">{{ $sellRequest->currency ?? 'LKR' }} {{ number_format((float) $sellRequest->expected_price, 2) }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_verification_status') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px; text-transform:uppercase;">{{ $sellRequest->verification_status }}</td>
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
                            {{ trans('ui.email_button_view_sell_request') }}
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
@endsection
