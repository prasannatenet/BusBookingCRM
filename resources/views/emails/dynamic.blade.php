<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#243047;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e4e8ee;border-radius:12px;">
        <tr><td style="padding:28px 32px;background:#14233b;color:#ffffff;border-radius:12px 12px 0 0;font-size:22px;font-weight:bold;">{{ $heading }}</td></tr>
        <tr><td style="padding:28px 32px;line-height:1.65;font-size:15px;">{!! $bodyHtml !!}</td></tr>
        @if ($footerHtml !== '')
            <tr><td style="padding:18px 32px;border-top:1px solid #e4e8ee;color:#64748b;font-size:13px;line-height:1.5;">{!! $footerHtml !!}</td></tr>
        @endif
    </table>
</body>
</html>
