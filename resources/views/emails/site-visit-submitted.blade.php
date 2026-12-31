@extends('emails.layouts.base')

@section('content')
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
    <tr>
        <td style="padding:0 0 20px 0; font-size:16px; color:#252A28;">
            <p style="margin:0 0 14px 0;">Dear {{ $recipient->name }},</p>
            <p style="margin:0 0 14px 0;">Your site visit request for <strong>{{ $property->title ?? __('ui.unknown_property') }}</strong> has been received.</p>
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr>
                    <td style="padding:8px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_property') }}</td>
                </tr>
                <tr>
                    <td style="padding:0 0 10px 0; font-size:14px;">{{ $property->title ?? __('ui.unknown_property') }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_requested_at') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px;">{{ $siteVisit->requested_at?->format('M d, Y · H:i') ?? __('ui.not_available') }}</td>
                </tr>
                <tr>
                    <td style="padding:8px 0 4px 0; font-size:13px; color:#6b7280;">{{ trans('ui.email_label_status') }}</td>
                </tr>
                <tr>
                    <td style="padding:0; font-size:14px; text-transform:uppercase;">{{ $siteVisit->status }}</td>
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
                            {{ trans('ui.email_button_view_site_visit') }}
                        </a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
@endsection
