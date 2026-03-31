<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alert Notification</title>
</head>
<body style="margin:0;padding:0;background-color:#18181b;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#18181b;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">
                    {{-- Header --}}
                    <tr>
                        <td style="padding:0 0 24px;">
                            <table cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="font-size:18px;font-weight:600;color:#ffffff;">
                                        &#9889; GRG SST
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Card --}}
                    <tr>
                        <td style="background-color:#27272a;border-radius:12px;border:1px solid rgba(255,255,255,0.1);padding:32px;">
                            {{-- Severity Badge --}}
                            <table cellpadding="0" cellspacing="0" style="margin-bottom:16px;">
                                <tr>
                                    <td style="
                                        display:inline-block;
                                        padding:4px 12px;
                                        border-radius:6px;
                                        font-size:12px;
                                        font-weight:600;
                                        text-transform:uppercase;
                                        letter-spacing:0.5px;
                                        {{ $alert->severity === 'critical' ? 'background-color:rgba(239,68,68,0.2);color:#f87171;' : 'background-color:rgba(245,158,11,0.2);color:#fbbf24;' }}
                                    ">
                                        {{ $alert->severity }}
                                    </td>
                                </tr>
                            </table>

                            {{-- Title --}}
                            <h1 style="margin:0 0 8px;font-size:20px;font-weight:600;color:#ffffff;">
                                {{ $alert->title }}
                            </h1>

                            {{-- Intro --}}
                            <p style="margin:0 0 16px;font-size:14px;color:#a1a1aa;">
                                {{ $introText }}
                            </p>

                            {{-- Divider --}}
                            <hr style="border:none;border-top:1px solid rgba(255,255,255,0.1);margin:16px 0;">

                            {{-- Body --}}
                            @foreach(explode("\n", $bodyText) as $paragraph)
                                @if(trim($paragraph))
                                    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#d4d4d8;">
                                        {{ $paragraph }}
                                    </p>
                                @endif
                            @endforeach

                            <div style="margin-bottom:24px;"></div>

                            @if($connector)
                                <table cellpadding="0" cellspacing="0" style="background-color:rgba(255,255,255,0.05);border-radius:8px;padding:16px;width:100%;margin-bottom:24px;">
                                    <tr>
                                        <td style="padding:16px;">
                                            <p style="margin:0 0 4px;font-size:12px;color:#71717a;text-transform:uppercase;letter-spacing:0.5px;">Connector</p>
                                            <p style="margin:0;font-size:14px;color:#ffffff;font-weight:500;">{{ $connector->name }}</p>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- CTA --}}
                            <table cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-radius:8px;background-color:#ffffff;">
                                        <a href="{{ $dashboardUrl }}" style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:600;color:#18181b;text-decoration:none;">
                                            View in Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:24px 0 0;text-align:center;">
                            @if($footerText)
                                <p style="margin:0 0 8px;font-size:12px;color:#52525b;">
                                    {{ $footerText }}
                                </p>
                            @endif
                            <p style="margin:0;font-size:12px;color:#3f3f46;">
                                {{ now()->format('M j, Y H:i') }} UTC
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
