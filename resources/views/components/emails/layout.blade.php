@props(['titulo' => null, 'situacao' => null, 'tom' => 'neutro', 'dados' => [], 'link' => null, 'rotuloLink' => 'Abrir no Coolify'])
@php
    $cor = ['erro' => '#c4231c', 'aviso' => '#a15c00', 'ok' => '#1a7f4b'][$tom] ?? '#5b5b66';
    $corpo = trim((string) $slot);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<style>
.corpo p { margin: 0 0 14px; }
.corpo p:last-child { margin-bottom: 0; }
.corpo a { color: #4b32c3; }
.corpo pre, .corpo code { font-family: Consolas, Menlo, monospace; font-size: 13px; background: #f4f4f6; }
.corpo pre { padding: 12px; white-space: pre-wrap; word-break: break-word; }
.corpo table { border-collapse: collapse; width: 100%; }
.corpo th, .corpo td { text-align: left; padding: 6px 8px 6px 0; border-bottom: 1px solid #e6e6ea; }
.corpo hr { border: 0; border-top: 1px solid #e6e6ea; margin: 18px 0; }
</style>
</head>
<body style="margin:0;padding:0;background:#f4f4f6;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f6;">
<tr><td align="center" style="padding:28px 14px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e6e6ea;border-radius:8px;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;color:#1c1c22;">
<tr><td style="padding:28px 28px 24px;">
@if ($situacao)
<div style="font-size:13px;line-height:18px;font-weight:600;color:{{ $cor }};padding-bottom:8px;">{{ $situacao }}</div>
@endif
@if ($titulo)
<h1 style="margin:0 0 16px;font-size:20px;line-height:27px;font-weight:600;color:#1c1c22;">{{ $titulo }}</h1>
@endif
@if ($corpo !== '')
<div class="corpo" style="font-size:15px;line-height:23px;color:#3a3a44;">{{ Illuminate\Mail\Markdown::parse($corpo) }}</div>
@endif
@if ($dados)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;border-top:1px solid #e6e6ea;font-size:14px;line-height:20px;">
@foreach ($dados as $rotulo => $valor)
<tr>
<td width="110" valign="top" style="padding:9px 12px 9px 0;border-bottom:1px solid #e6e6ea;color:#6b6b76;">{{ $rotulo }}</td>
<td valign="top" style="padding:9px 0;border-bottom:1px solid #e6e6ea;color:#1c1c22;word-break:break-word;">{{ $valor }}</td>
</tr>
@endforeach
</table>
@endif
@if ($link)
<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:22px;">
<tr><td style="background:#1c1c22;border-radius:6px;">
<a href="{{ $link }}" style="display:inline-block;padding:11px 18px;font-size:14px;line-height:18px;font-weight:600;color:#ffffff;text-decoration:none;">{{ $rotuloLink }}</a>
</td></tr>
</table>
@endif
</td></tr>
</table>
<div style="max-width:560px;padding:14px 0 0;font-family:-apple-system,'Segoe UI',Roboto,Arial,sans-serif;font-size:12px;line-height:18px;color:#6b6b76;">Enviado pelo Coolify em {{ parse_url(base_url(), PHP_URL_HOST) }}</div>
</td></tr>
</table>
</body>
</html>
