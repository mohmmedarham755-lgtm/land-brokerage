@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear {{ $recipient->name }},</p>
            <p style="margin:0 0 14px 0;">Welcome to {{ $appName }}! Thank you for creating an account with us.</p>
            <p style="margin:0 0 14px 0;">You can now browse properties, submit inquiries, request site visits, and track your requests from your dashboard.</p>
        </td>
    </tr>
    <tr>
        <td align="center" style="padding:26px 0;">
            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td align="center" bgcolor="#123C32" style="border-radius:6px;">
                        <a href="{{ $appUrl }}" style="display:inline-block; padding:12px 24px; font-size:14px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:6px;">
                            {{ trans('ui.email_button_dashboard') }}
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="padding:20px 0 0 0; font-size:14px; color:#6b7280; border-top:1px solid #e5e7eb;">
            <p style="margin:0;">If you did not create this account, please contact us immediately.</p>
        </td>
    </tr>
</table>
@endsection
