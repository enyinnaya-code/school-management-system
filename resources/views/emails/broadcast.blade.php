<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f3f5fa;font-family:Arial,Helvetica,sans-serif;color:#1b2233">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5fa;padding:24px 0">
    <tr><td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dde1ea">
            <tr><td style="background:#0d1b3e;padding:18px 24px;color:#ffffff">
                <div style="font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#f7c51e">{{ \App\Models\SiteSetting::allKeyed()['diocese'] ?? '' }}</div>
                <div style="font-size:20px;font-weight:bold">{{ school_name() }}</div>
            </td></tr>
            <tr><td style="padding:24px;font-size:15px;line-height:1.6">
                <h2 style="margin:0 0 14px;font-size:20px;color:#0d1b3e">{{ $subjectLine }}</h2>
                {!! nl2br(e($messageBody)) !!}
            </td></tr>
            <tr><td style="padding:16px 24px;background:#f3f5fa;font-size:12px;color:#5a6477;border-top:1px solid #dde1ea">
                You are receiving this because you are a parent or staff member of {{ school_name() }}.
                @php($phone = \App\Models\SiteSetting::allKeyed()['phone'] ?? '')
                @if($phone)<br>Questions? Call {{ $phone }}.@endif
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
