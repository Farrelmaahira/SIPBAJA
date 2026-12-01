<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 24px; color: #14201c;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4ebe8; border-radius: 12px; padding: 24px;">
        <div style="border-bottom: 1px solid #e4ebe8; padding-bottom: 12px; margin-bottom: 16px;">
            <strong style="color: #0b7a4e; font-size: 16px;">SIPBAJA</strong>
        </div>

        <p style="margin: 0 0 12px 0; font-size: 14px;">
            Halo, <strong>{{ $recipientName ?: 'Pengguna' }}</strong>
        </p>

        <h2 style="margin: 0 0 10px 0; font-size: 16px; color: #14201c;">{{ $judul }}</h2>
        <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #3f4e49;">{{ $pesan }}</p>

        @php($targetUrl = $actionUrl ?: config('app.frontend_url', config('app.url')))
        @if($targetUrl)
            <a href="{{ $targetUrl }}" style="display: inline-block; background-color: #0b7a4e; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-size: 13px; font-weight: bold;">
                Buka SIPBAJA
            </a>
        @endif

        <p style="margin: 24px 0 0 0; font-size: 12px; color: #8a9a95;">
            Email ini dikirim otomatis oleh sistem SIPBAJA. Mohon tidak membalas email ini.
        </p>
    </div>
</body>
</html>
