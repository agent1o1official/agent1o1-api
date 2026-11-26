@php
    $brand = config('mail.brand');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $campaignSubject }}</title>
    <style>
        .campaign-body h1 { color: #101828; font-size: 22px; line-height: 1.3; margin: 0 0 16px; }
        .campaign-body h2 { color: #101828; font-size: 18px; margin: 24px 0 12px; }
        .campaign-body h3 { color: #101828; font-size: 16px; margin: 20px 0 8px; }
        .campaign-body p, .campaign-body ul, .campaign-body ol { margin: 0 0 16px; }
        .campaign-body a { color: #2f6b1f; font-weight: 600; }
        .campaign-body img { max-width: 100%; height: auto; border-radius: 8px; }
        .campaign-body blockquote { margin: 0 0 16px; padding: 12px 16px; border-left: 4px solid #c4ee3d; background: #f7fbe8; border-radius: 0 8px 8px 0; }
        .campaign-body hr { border: 0; border-top: 1px solid #eaecf0; margin: 24px 0; }
        .campaign-body code { background: #f2f4f7; border-radius: 4px; padding: 2px 6px; font-size: 14px; }
        @media only screen and (max-width: 600px) {
            .campaign-card-cell { padding: 28px 24px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f4f5f1;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#344054;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#f4f5f1;">
        <tr>
            <td align="center" style="padding:32px 16px 24px;">
                <a href="{{ $brand['url'] }}" style="display:inline-block;text-decoration:none;">
                    <table cellpadding="0" cellspacing="0" role="presentation" align="center">
                        <tr>
                            <td style="vertical-align:middle;">
                                <img src="{{ $brand['logo_url'] }}" width="40" height="40" alt="{{ $brand['name'] }}" style="display:block;border:0;border-radius:10px;width:40px;height:40px;">
                            </td>
                            <td style="vertical-align:middle;padding-left:10px;color:#101828;font-size:20px;font-weight:800;letter-spacing:-0.02em;">
                                {{ $brand['name'] }}
                            </td>
                        </tr>
                    </table>
                </a>
            </td>
        </tr>
        <tr>
            <td align="center" style="padding:0 16px;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:570px;background:#ffffff;border:1px solid #e4e7dd;border-radius:12px;">
                    <tr>
                        <td height="4" style="height:4px;font-size:0;line-height:0;background:#c4ee3d;background-image:linear-gradient(90deg,#cff54a 0%,#b7e52f 60%,#2f6b1f 100%);border-radius:12px 12px 0 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="campaign-card-cell campaign-body" style="padding:36px 40px;font-size:16px;line-height:1.6;color:#344054;">
                            {!! $bodyHtml !!}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td align="center" style="padding:24px 16px 40px;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:570px;">
                    <tr>
                        <td align="center" style="font-size:12px;line-height:1.6;color:#667085;">
                            <p style="margin:0 0 6px;">
                                <strong style="color:#344054;">{{ $brand['name'] }}</strong>@if (filled($brand['tagline'])) · {{ $brand['tagline'] }}@endif
                            </p>
                            <p style="margin:0 0 6px;">
                                @if ($unsubscribeUrl)
                                    You are receiving this because you have an account with {{ $brand['name'] }}.
                                    <a href="{{ $unsubscribeUrl }}" style="color:#475467;">Unsubscribe</a> from these emails.
                                @else
                                    This is a service message about your {{ $brand['name'] }} account.
                                @endif
                            </p>
                            <p style="margin:0;">
                                <a href="{{ $brand['url'] }}" style="color:#475467;">Open {{ $brand['name'] }}</a>@if (filled($brand['support_email'])) · <a href="mailto:{{ $brand['support_email'] }}" style="color:#475467;">{{ $brand['support_email'] }}</a>@endif
                                <br>© {{ date('Y') }} {{ $brand['name'] }}. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
