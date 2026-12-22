<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
    @php($eventTemplate = $eventTemplate ?? false)
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;color:#10294d;font-family:Arial,sans-serif">
@php($greetingParts = preg_split('/\s+/', trim($greeting), 2) ?: [])
@php($actionButtons = $actionButtons ?? [['label' => $actionLabel ?? '', 'url' => $actionUrl ?? '']])
@php($footerWaveBands = [[4, 0], [8, 0], [14, 1], [22, 2], [30, 4], [38, 6], [46, 8], [54, 10], [60, 13], [66, 16], [70, 20], [72, 24], [72, 28], [68, 32], [64, 36], [64, 36]])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#f1f5f9">
    <tr>
        <td align="center" style="padding:18px 10px">
            <table role="presentation" width="580" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:580px;background-color:#ffffff;border-radius:9px;overflow:hidden;box-shadow:0 2px 8px rgba(8,46,104,.12)">
                <tr>
                    <td style="padding:0;background-color:#f1f5f9">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-radius:9px;background-color:#ffcf00">
                            <tr>
                                <td width="18%" align="center" style="padding:8px 4px;color:#06214c">
                                    @if($isPreview)
                                    <svg width="86" height="58" viewBox="0 0 96 64" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 24L18 20M3 31L20 26M6 38L21 34M11 44L22 41" stroke="#06214c" stroke-width="3" stroke-linecap="round"/><g transform="rotate(-11 54 32)"><rect x="26" y="13" width="56" height="36" rx="4" fill="#ffcf00" stroke="#06214c" stroke-width="4"/><path d="M26 15L54 35L82 15M26 47L45 31M82 47L63 31" stroke="#06214c" stroke-width="3.5"/></g></svg>
                                    @else
                                    <img src="cid:email-logo-header" width="86" height="58" alt="Correos de Bolivia" style="display:block;border:0;width:86px;height:58px">
                                    @endif
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="display:none">
                                        <tr>
                                            <td style="padding-right:4px;color:#06214c;font-size:17px;white-space:nowrap">╱╱╱</td>
                                            <td style="color:#06214c;font-size:48px;line-height:1"><span style="display:inline-block;transform:rotate(-12deg)">✉</span></td>
                                        </tr>
                                    </table>
                                </td>
                                <td align="center" style="padding:8px 4px">
                                    <p style="margin:0;color:#06214c;font-family:Arial,sans-serif;font-size:25px;font-weight:bold;line-height:1.1">{{ $brandName }}</p>
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:5px auto 0;border-radius:16px;background-color:#06214c">
                                        <tr><td style="padding:4px 10px;color:#ffffff;font-family:Arial,sans-serif;font-size:9px;font-weight:bold;white-space:nowrap">{{ $headerTagline }}</td></tr>
                                    </table>
                                </td>
                                <td width="18%" style="padding:0;background:#ffcf00">
                                    @if($isPreview)
                                    <svg width="100%" height="84" viewBox="0 0 130 102" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" style="display:block"><polygon points="35,102 52,102 108,0 91,0" fill="#06214c"/><polygon points="60,102 130,102 130,0 116,0" fill="#06214c"/></svg>
                                    @else
                                    <img src="cid:email-header-diagonal" width="100%" height="84" alt="" style="display:block;border:0;width:100%;max-width:130px;height:84px">
                                    @endif
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="display:none;width:100%">
                                        @foreach([80, 76, 72, 68, 64, 60, 56, 52, 48, 44, 40, 36, 32, 28, 24, 20] as $leftWidth)
                                            @php($rightWidth = 100 - $leftWidth - 18)
                                            <tr>
                                                <td style="padding:0;font-size:1px;line-height:5px">
                                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%">
                                                        <tr>
                                                            <td width="{{ $leftWidth }}%" style="padding:0;font-size:1px;line-height:5px;background-color:#ffcf00">&nbsp;</td>
                                                            <td width="2%" style="padding:0;font-size:1px;line-height:5px;background-color:#06214c">&nbsp;</td>
                                                            <td width="7%" style="padding:0;font-size:1px;line-height:5px;background-color:#ffcf00">&nbsp;</td>
                                                            <td width="2%" style="padding:0;font-size:1px;line-height:5px;background-color:#06214c">&nbsp;</td>
                                                            <td width="7%" style="padding:0;font-size:1px;line-height:5px;background-color:#ffcf00">&nbsp;</td>
                                                            <td width="{{ $rightWidth }}%" style="padding:0;font-size:1px;line-height:5px;{{ $loop->first ? 'border-top-right-radius:9px;' : ($loop->last ? 'border-bottom-right-radius:9px;' : '') }}background-color:#06214c">&nbsp;</td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 26px 28px;border-right:1px solid #e0e7f0;border-left:1px solid #e0e7f0;background-color:#ffffff;color:#10294d">
                        @if($eventTemplate)
                            <div class="email-event-content">{!! $message !!}</div>
                        @else
                        <span style="display:inline-block;border-radius:18px;background-color:#ffcf18;padding:8px 18px;color:#082e68;font-size:13px;font-weight:bold;text-transform:uppercase">{{ $noticeLabel }}</span>
                        <h1 style="margin:12px 0 18px;color:#082e68;font-size:29px;font-weight:bold;line-height:1.25;text-transform:uppercase">{{ $subject }}</h1>
                        <p style="margin:0 0 22px;color:#17233b;font-size:16px;line-height:1.5">{{ $greetingParts[0] ?? $greeting }}@if(isset($greetingParts[1])) <strong>{{ $greetingParts[1] }}</strong>@endif</p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 22px;border-radius:10px;background-color:#f0f3fa">
                            <tr>
                                <td style="border-left:6px solid #082e68;border-radius:10px;padding:20px 22px;color:#17233b;font-size:15px;line-height:1.65">
                                    {!! $message !!}
                                </td>
                            </tr>
                        </table>
                        @endif

                        @if(!$eventTemplate && ($attachments !== [] || $isPreview))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 22px;border:1px dashed #9aabc6;border-radius:12px;background-color:#ffffff">
                                <tr>
                                    <td style="padding:16px 18px">
                                        <p style="margin:0 0 10px;color:#082e68;font-size:15px;font-weight:bold">&#128206; &nbsp; Documento Oficial Adjunto:</p>
                                        @forelse($attachments as $attachment)
                                            <p style="margin:6px 0;color:#17233b;font-size:13px;line-height:1.5">
                                                <strong>{{ $attachment['name'] }}</strong>
                                                <span style="color:#64748b"> · {{ number_format(($attachment['size'] ?? 0) / 1024, 0) }} KB</span>
                                            </p>
                                        @empty
                                            <p style="margin:6px 0;color:#52637d;font-size:13px;line-height:1.5">Los documentos adjuntos aparecerán aquí.</p>
                                        @endforelse
                                        @if($attachments !== [])
                                            <p style="margin:10px 0 0;color:#52637d;font-size:11px">Descarga los archivos desde los adjuntos de este correo.</p>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        @endif

                        @if(!$eventTemplate)
                        @foreach($actionButtons as $actionButton)
                            @php($buttonLabel = trim((string) ($actionButton['label'] ?? '')))
                            @php($buttonUrl = trim((string) ($actionButton['url'] ?? '')))
                            @if($buttonLabel !== '' && $buttonUrl !== '')
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:2px auto 4px">
                                    <tr>
                                        <td align="center" style="border:1px solid #e6b900;border-radius:22px;background-color:#ffcf18">
                                            <a href="{{ $buttonUrl }}" @if($isPreview) target="_blank" rel="noopener noreferrer" @endif style="display:inline-block;border-radius:22px;padding:13px 23px;color:#082e68;font-size:17px;font-weight:bold;text-decoration:none">↗ &nbsp; {{ $buttonLabel }} &nbsp; &rarr;</a>
                                        </td>
                                    </tr>
                                </table>
                            @elseif($isPreview && ($buttonLabel !== '' || $buttonUrl !== '' || $loop->count === 1))
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:2px auto 4px">
                                    <tr>
                                        <td align="center" style="border:1px solid #e6b900;border-radius:22px;background-color:#ffcf18">
                                            <span style="display:inline-block;border-radius:22px;padding:13px 23px;color:#082e68;font-size:17px;font-weight:bold">↗ &nbsp; {{ $buttonLabel ?: 'Acceder a la Intranet AGBC' }} &nbsp; &rarr;</span>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin:8px 0 0;color:#64748b;font-size:10px;text-align:center">{{ $buttonLabel === '' && $buttonUrl === '' ? 'Completa el enlace del botón para incluirlo en el correo enviado.' : 'Completa el texto y el enlace del botón para incluirlo en el correo enviado.' }}</p>
                            @endif
                        @endforeach
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="border-top:5px solid #ffcf00;background-color:#eef2f7;padding:18px 20px 0">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td width="40%" style="border-right:1px solid #8797b0;padding:0 14px 10px 0;color:#06214c">
                                    @if($isPreview)
                                    <svg width="62" height="40" viewBox="0 0 96 64" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 24L18 20M3 31L20 26M6 38L21 34" stroke="#ffcf00" stroke-width="3.5" stroke-linecap="round"/><g transform="rotate(-10 54 32)"><rect x="26" y="13" width="56" height="36" rx="4" fill="#ffcf00" stroke="#06214c" stroke-width="4"/><path d="M26 15L54 35L82 15M26 47L45 31M82 47L63 31" stroke="#06214c" stroke-width="3.5"/></g></svg>
                                    @else
                                    <img src="cid:email-logo-footer" width="62" height="40" alt="Correos de Bolivia" style="display:block;border:0;width:62px;height:40px">
                                    @endif
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="display:none">
                                        <tr>
                                            <td style="padding-right:3px;color:#ffcf00;font-size:12px;white-space:nowrap">╱╱╱</td>
                                            <td style="padding-right:7px;color:#06214c;font-size:38px;line-height:1">✉</td>
                                            <td style="color:#06214c;font-family:Arial,sans-serif;font-size:12px;font-weight:bold;line-height:1.1">CORREOS<br>DE BOLIVIA</td>
                                        </tr>
                                    </table>
                                </td>
                                <td style="padding:0 0 10px 16px;color:#10294d;font-family:Arial,sans-serif">
                                    <p style="margin:0 0 5px;font-size:12px;font-weight:bold;text-transform:uppercase">Emitido por: {{ mb_strtoupper($senderName) }}</p>
                                    <p style="margin:0;color:#33445f;font-size:10px">Agencia Boliviana de Correos &bull; Conectando a Bolivia</p>
                                    @if($senderAddress)
                                        <p style="margin:4px 0 0;color:#52637d;font-size:9px">{{ $senderAddress }}</p>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        <p style="margin:8px 0 14px;color:#33445f;font-family:Arial,sans-serif;font-size:9px;line-height:1.5;text-align:center">Este es un mensaje institucional oficial generado automáticamente desde el panel de administración de la Intranet.<br>Para consultas oficiales, comuníquese con su jefatura de unidad correspondiente.</p>
                        @if($isPreview)
                        <svg width="100%" height="38" viewBox="0 0 640 38" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg" style="display:block"><path d="M0,4 Q200,32 450,24 T640,0 L640,38 L0,38 Z" fill="#ffcf00"/><path d="M405,38 Q525,22 640,0 L640,38 Z" fill="#06214c"/></svg>
                        @else
                         <img src="cid:email-footer-wave" width="580" height="38" alt="" style="display:block;border:0;width:100%;height:38px">
                        @endif
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="display:none;width:100%;background-color:#eef2f7">
                            @foreach($footerWaveBands as [$yellowWidth, $navyWidth])
                                @php($middleWidth = 100 - $yellowWidth - $navyWidth)
                                <tr>
                                    <td style="padding:0;font-size:1px;line-height:2px">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%">
                                            <tr>
                                                <td width="{{ $yellowWidth }}%" style="padding:0;font-size:1px;line-height:2px;background-color:#ffcf00">&nbsp;</td>
                                                <td width="{{ $middleWidth }}%" style="padding:0;font-size:1px;line-height:2px;background-color:#eef2f7">&nbsp;</td>
                                                <td width="{{ $navyWidth }}%" style="padding:0;font-size:1px;line-height:2px;{{ $loop->last ? 'border-bottom-right-radius:9px;' : '' }}background-color:#06214c">&nbsp;</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
