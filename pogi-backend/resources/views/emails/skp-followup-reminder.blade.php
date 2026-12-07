<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pengingat Pemenuhan SKP POGI</title>
</head>
<body style="margin:0;padding:24px;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
    <tr>
      <td style="padding:20px 24px;background:linear-gradient(135deg,#0f766e,#16b3ac);color:#ffffff;">
        <h1 style="margin:0;font-size:18px;font-weight:700;">POGI SKP Tracker</h1>
        <p style="margin:6px 0 0;font-size:12px;opacity:0.9;">{{ $targetLabel }}</p>
      </td>
    </tr>
    <tr>
      <td style="padding:24px;font-size:14px;line-height:1.6;">
        <p style="margin-top:0;">Yth. <strong>{{ $doctorName }}</strong>,</p>
        @if(!empty($branchName) && $branchName !== '-')
          <p style="margin:0 0 12px;color:#475569;font-size:12px;">Cabang: {{ $branchName }}</p>
        @endif
        <div style="padding:14px 16px;background:#f8fafc;border-left:4px solid #16b3ac;border-radius:8px;white-space:pre-line;">{{ $messageBody }}</div>
        <p style="margin:20px 0 12px;">Silakan masuk ke Portal Mandiri Anggota POGI untuk memperbarui logbook serta mengunggah tautan Google Drive bukti kegiatan SKP Anda.</p>
        <p style="margin:0;">
          <a href="{{ rtrim((string) config('app.url'), '/') }}/doctor/login" style="display:inline-block;padding:10px 18px;background:#16b3ac;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;font-size:13px;">Buka Portal Dokter POGI</a>
        </p>
      </td>
    </tr>
    <tr>
      <td style="padding:14px 24px;background:#f8fafc;color:#64748b;font-size:11px;border-top:1px solid #e2e8f0;">
        Email ini dikirim secara otomatis oleh sistem POGI SKP Tracker.
      </td>
    </tr>
  </table>
</body>
</html>
