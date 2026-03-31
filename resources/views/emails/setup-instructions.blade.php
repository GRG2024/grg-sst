<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Instructions</title>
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

                    {{-- Welcome Card (from template intro) --}}
                    <tr>
                        <td style="background-color:#27272a;border-radius:12px;border:1px solid rgba(255,255,255,0.1);padding:32px;margin-bottom:16px;">
                            @foreach(explode("\n", $introText) as $paragraph)
                                @if($loop->first)
                                    <h1 style="margin:0 0 8px;font-size:22px;font-weight:600;color:#ffffff;">
                                        {{ $paragraph }}
                                    </h1>
                                @elseif(trim($paragraph))
                                    <p style="margin:0 0 0;font-size:15px;line-height:1.6;color:#d4d4d8;">
                                        {{ $paragraph }}
                                    </p>
                                @endif
                            @endforeach
                        </td>
                    </tr>

                    {{-- Spacer --}}
                    <tr><td style="height:16px;"></td></tr>

                    {{-- Step 1: Pixel --}}
                    <tr>
                        <td style="background-color:#27272a;border-radius:12px;border:1px solid rgba(255,255,255,0.1);padding:32px;">
                            <table cellpadding="0" cellspacing="0" style="margin-bottom:12px;">
                                <tr>
                                    <td style="display:inline-block;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;background-color:rgba(99,102,241,0.2);color:#818cf8;">
                                        STEP 1
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 8px;font-size:18px;font-weight:600;color:#ffffff;">
                                Install the Tracking Pixel
                            </h2>

                            {{-- Body text from template --}}
                            @foreach(explode("\n", $bodyText) as $paragraph)
                                @if(trim($paragraph))
                                    <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#a1a1aa;">
                                        {{ $paragraph }}
                                    </p>
                                @endif
                            @endforeach

                            {{-- Code block (always shown, not editable) --}}
                            <table cellpadding="0" cellspacing="0" style="width:100%;margin-bottom:16px;margin-top:16px;">
                                <tr>
                                    <td style="background-color:#09090b;border-radius:8px;border:1px solid rgba(255,255,255,0.1);padding:16px;font-family:'SF Mono',Monaco,Menlo,Consolas,monospace;font-size:13px;line-height:1.8;color:#a3e635;word-break:break-all;">
                                        &lt;script src="{{ $pixelUrl }}"<br>
                                        &nbsp;&nbsp;&nbsp;&nbsp;data-token="{{ $site->token }}"<br>
                                        &nbsp;&nbsp;&nbsp;&nbsp;async&gt;&lt;/script&gt;
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Spacer --}}
                    <tr><td style="height:16px;"></td></tr>

                    @if($includeWooCommerce)
                    {{-- Step 2: WooCommerce --}}
                    <tr>
                        <td style="background-color:#27272a;border-radius:12px;border:1px solid rgba(255,255,255,0.1);padding:32px;">
                            <table cellpadding="0" cellspacing="0" style="margin-bottom:12px;">
                                <tr>
                                    <td style="display:inline-block;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;background-color:rgba(99,102,241,0.2);color:#818cf8;">
                                        STEP 2
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 8px;font-size:18px;font-weight:600;color:#ffffff;">
                                WooCommerce Integration
                            </h2>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#a1a1aa;">
                                For full ecommerce tracking (product views, add to cart, checkout, purchase), add the WooCommerce script after the main pixel:
                            </p>

                            {{-- Code block --}}
                            <table cellpadding="0" cellspacing="0" style="width:100%;margin-bottom:16px;">
                                <tr>
                                    <td style="background-color:#09090b;border-radius:8px;border:1px solid rgba(255,255,255,0.1);padding:16px;font-family:'SF Mono',Monaco,Menlo,Consolas,monospace;font-size:13px;line-height:1.8;color:#a3e635;word-break:break-all;">
                                        &lt;script src="{{ $wooCommerceUrl }}"<br>
                                        &nbsp;&nbsp;&nbsp;&nbsp;async&gt;&lt;/script&gt;
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#a1a1aa;">
                                Then add the PHP data layer snippet to your theme's <code style="background-color:rgba(255,255,255,0.1);padding:2px 6px;border-radius:4px;font-size:13px;color:#e4e4e7;">functions.php</code>. See the full instructions:
                            </p>

                            <table cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-radius:8px;border:1px solid rgba(255,255,255,0.15);">
                                        <a href="{{ $wooCommerceDocsUrl }}" style="display:inline-block;padding:10px 20px;font-size:14px;font-weight:500;color:#ffffff;text-decoration:none;">
                                            View WooCommerce Guide &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Spacer --}}
                    <tr><td style="height:16px;"></td></tr>
                    @endif

                    {{-- Docs Link --}}
                    <tr>
                        <td style="background-color:#27272a;border-radius:12px;border:1px solid rgba(255,255,255,0.1);padding:24px;text-align:center;">
                            <p style="margin:0 0 12px;font-size:14px;color:#a1a1aa;">
                                Full integration documentation:
                            </p>
                            <table cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#ffffff;">
                                        <a href="{{ $docsUrl }}" style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:600;color:#18181b;text-decoration:none;">
                                            View Documentation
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
                                Sent by GRG SST for {{ $site->name }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
