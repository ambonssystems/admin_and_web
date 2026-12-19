@php
    $blue = $brand['blue']; $ink = $brand['ink'];
    $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>{{ $heading }}</title>
<style>
  body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
  table { border-collapse: collapse; mso-table-lspace: 0; mso-table-rspace: 0; }
  img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
  a { color: {{ $blue }}; }
  @media only screen and (max-width: 620px) {
    .wrap { width: 100% !important; }
    .pad { padding-left: 20px !important; padding-right: 20px !important; }
    .code { font-size: 28px !important; letter-spacing: 6px !important; }
  }
  @media (prefers-color-scheme: dark) {
    .bg-page { background-color: #0e1018 !important; }
    .bg-card { background-color: #181b2a !important; }
    .t-main { color: #f1f2f8 !important; }
    .t-soft { color: #aeb2c6 !important; }
    .rule { border-color: #2a2e45 !important; }
    a { color: #aab3ff !important; }
  }
</style>
</head>
<body class="bg-page" style="margin:0;padding:0;background-color:#f3f4f9;">
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">{{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-page" bgcolor="#f3f4f9" style="background-color:#f3f4f9;">
<tr><td align="center" style="padding:28px 12px;">
  <table role="presentation" class="wrap" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">
    <tr><td class="bg-card" bgcolor="#ffffff" style="background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e3e5f0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        {{-- header --}}
        <tr><td height="4" bgcolor="{{ $blue }}" style="background-color:{{ $blue }};height:4px;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td bgcolor="#ffffff" class="pad" style="background-color:#ffffff;padding:22px 36px;border-bottom:1px solid #e3e5f0;">
          @if ($logo)
            <img src="{{ $logo[0] }}" width="{{ $logo[1] }}" height="{{ $logo[2] }}" alt="{{ $t['brand_name'] }}" style="display:block;width:{{ $logo[1] }}px;height:{{ $logo[2] }}px;max-width:100%;border:0;object-fit:contain;">
          @else
            <span style="font-family:{{ $font }};font-size:22px;line-height:28px;font-weight:500;color:{{ $blue }};">{{ $t['brand_name'] }}</span>
          @endif
        </td></tr>
        {{-- body --}}
        <tr><td class="pad" style="padding:36px 36px 8px;font-family:{{ $font }};">
          <h1 class="t-main" style="margin:0 0 16px;font-family:{{ $font }};font-size:26px;line-height:32px;font-weight:500;color:#12141f;">{{ $heading }}</h1>
          @if ($name)<p class="t-main" style="margin:0 0 12px;font-size:16px;line-height:24px;font-weight:400;color:#12141f;">Hi {{ $name }},</p>@endif
          @foreach ($lines as $l)<p class="t-soft" style="margin:0 0 16px;font-size:16px;line-height:24px;font-weight:400;color:#474c62;white-space:pre-line;">{{ $l }}</p>@endforeach
          @if (!empty($details))
          <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 16px;">
            @foreach ($details as $k => $val)<tr><td class="t-soft" style="padding:2px 18px 2px 0;font-size:15px;line-height:22px;font-weight:400;color:#6b7080;">{{ $k }}</td><td class="t-main" style="padding:2px 0;font-size:15px;line-height:22px;font-weight:400;color:#12141f;">{{ $val }}</td></tr>@endforeach
          </table>
          @endif
          @if (!empty($steps))
          <p class="t-main" style="margin:8px 0 8px;font-size:16px;line-height:24px;font-weight:500;color:#12141f;">What happens next</p>
          @foreach ($steps as $i => $s)<p class="t-soft" style="margin:0 0 6px;font-size:16px;line-height:24px;font-weight:400;color:#474c62;">{{ $i + 1 }}. {{ $s }}</p>@endforeach
          <p class="t-soft" style="margin:14px 0 8px;font-size:15px;line-height:22px;font-weight:400;color:#474c62;">Questions? Write to <a href="mailto:{{ $t['support_email'] }}" style="color:{{ $blue }};text-decoration:none;">{{ $t['support_email'] }}</a>.</p>
          @endif
        </td></tr>
        @if ($code !== null)
        <tr><td class="pad" align="center" style="padding:8px 36px 0;font-family:{{ $font }};">
          <p class="t-main" style="margin:0 0 2px;font-size:15px;line-height:22px;font-weight:400;color:#12141f;">Your verification code</p>
          <p class="t-soft" style="margin:0 0 12px;font-size:14px;line-height:21px;font-weight:400;color:#474c62;">Expires in {{ $minutes }} minutes</p>
          <span class="code t-main" style="display:block;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;font-size:36px;line-height:44px;font-weight:600;letter-spacing:10px;color:#12141f;text-align:center;">{{ $code }}</span>
        </td></tr>
        <tr><td class="pad" align="center" style="padding:14px 36px 0;font-family:{{ $font }};">
          <p class="t-soft" style="margin:0 0 6px;font-size:14px;line-height:21px;font-weight:400;color:#474c62;">Do not share this code with anyone. Ambons will never ask for it.</p>
          <p class="t-soft" style="margin:0 0 8px;font-size:14px;line-height:21px;font-weight:400;color:#474c62;">If you didn't request this, you can safely ignore this email.</p>
        </td></tr>
        @elseif ($cta)
        <tr><td class="pad" style="padding:4px 36px 8px;">
          <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="{{ $blue }}" style="background-color:{{ $blue }};border-radius:999px;">
            <a href="{{ $ctaUrl }}" style="display:inline-block;padding:12px 26px;font-family:{{ $font }};font-size:15px;line-height:20px;font-weight:500;color:{{ $ink }};text-decoration:none;">{{ $cta }}</a>
          </td></tr></table>
        </td></tr>
        @endif
        {{-- footer --}}
        <tr><td class="pad" style="padding:28px 36px 32px;font-family:{{ $font }};">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="rule" style="border-top:1px solid #e3e5f0;padding-top:20px;">
            <p class="t-soft" style="margin:0 0 6px;font-size:13px;line-height:20px;font-weight:400;color:#6b7080;">{{ $t['footer_copyright'] }}</p>
            <p class="t-soft" style="margin:0 0 6px;font-size:13px;line-height:20px;font-weight:400;color:#6b7080;">{{ $t['address'] }}</p>
            <p class="t-soft" style="margin:0;font-size:13px;line-height:20px;font-weight:400;color:#6b7080;">
              <a href="{{ $t['website_url'] }}" style="color:{{ $blue }};text-decoration:none;">{{ preg_replace('#^https?://#', '', rtrim($t['website_url'], '/')) }}</a> &nbsp;|&nbsp;
              <a href="mailto:{{ $t['support_email'] }}" style="color:{{ $blue }};text-decoration:none;">{{ $t['support_email'] }}</a> &nbsp;|&nbsp;
              <a href="{{ $t['privacy_url'] }}" style="color:{{ $blue }};text-decoration:none;">Privacy</a> &nbsp;|&nbsp;
              <a href="{{ $t['terms_url'] }}" style="color:{{ $blue }};text-decoration:none;">Terms</a>
            </p>
          </td></tr></table>
        </td></tr>
      </table>
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
