@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear {{ $recipient->name }},</p>
            <p style="margin:0 0 14px 0;">Great news! Your sell request for <strong>{{ $sellRequest->property_address }}</strong> has been verified.</p>
            @if ($verifier)
            <p style="margin:0 0 14px 0;">Verified by: <strong>{{ $verifier->name }}</strong></p>
            @endif
            <p style="margin:0;">Your property is now ready to be listed and matched with interested buyers.</p>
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
