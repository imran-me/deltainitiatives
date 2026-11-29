{{--
    Branded HTML e-mail layout (table-based, inline styles for e-mail clients).
    @extends('core::mail.layout')
    @section('preheader', 'Short preview text')
    @section('content') ... @endsection
    Helpers: @include('core::mail.button', ['url' => ..., 'label' => ...])
             @include('core::mail.panel', ['slot' => '...html...'])  (use @component with slot if preferred)
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <title>{{ setting('site_name') }}</title>
</head>
<body style="margin:0;padding:0;background:#F3F7FC;font-family:'Montserrat','Segoe UI',Roboto,'Anek Bangla','Noto Sans Bengali',Arial,sans-serif;color:#0A1F4E;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F7FC;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                        <td style="background:#0A1F4E;border-radius:16px 16px 0 0;padding:26px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0"><tr>
                                <td style="vertical-align:middle;padding-right:12px;">
                                    <img src="{{ asset('images/delta-mark.png') }}" width="34" height="34" alt="" style="display:block;border:0;">
                                </td>
                                <td style="vertical-align:middle;font-size:13px;letter-spacing:4px;color:#ffffff;">
                                    <strong>DELTA</strong> <span style="color:#3A9A7C;">INITIATIVES</span>
                                </td>
                            </tr></table>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;padding:36px 32px 28px;font-size:15px;line-height:1.65;color:#1C3150;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-top:1px solid #E1E7EF;border-radius:0 0 16px 16px;padding:20px 32px 26px;font-size:12px;line-height:1.6;color:#546A88;">
                            <strong style="color:#0A1F4E;">{{ setting('site_name') }}</strong> Â· {{ setting('site_descriptor') }}<br>
                            {{ setting('contact_address') }} Â· <a href="mailto:{{ setting('contact_email') }}" style="color:#006A4E;">{{ setting('contact_email') }}</a><br>
                            <em style="color:#0A1F4E;">{{ setting('site_tagline') }}</em>
                            @hasSection('footer')
                                <br><br>@yield('footer')
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
