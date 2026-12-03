<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode OTP</title>
</head>
<body style="margin: 0; padding: 24px; color: #242424; font-family: Arial, sans-serif;">
    <main style="max-width: 560px; margin: 0 auto;">
        <h1 style="font-size: 22px;">Kode OTP Anda</h1>
        <p>Gunakan kode berikut untuk melanjutkan proses pada akun Anda:</p>
        <p style="padding: 16px; background: #f5f5f5; font-size: 30px; font-weight: bold; letter-spacing: 8px; text-align: center;">
            {{ $code }}
        </p>
        <p>Kode berlaku selama 10 menit dan hanya dapat digunakan satu kali.</p>
        <p>Jika Anda tidak meminta kode ini, abaikan email ini. Jangan bagikan kode ini kepada siapa pun.</p>
    </main>
</body>
</html>
