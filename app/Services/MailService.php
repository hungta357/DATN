<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../../vendor/autoload.php';

class MailService
{
    public function sendPasswordResetOtp(string $email, string $name, string $otp): void
    {
        $host = getenv('MAIL_SMTP_HOST') ?: '';
        $username = getenv('MAIL_SMTP_USERNAME') ?: '';
        $password = getenv('MAIL_SMTP_PASSWORD') ?: '';
        $fromEmail = getenv('MAIL_FROM_EMAIL') ?: $username;

        if ($host === '' || $username === '' || $password === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('SMTP is not configured.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';
        $mail->Port = (int) (getenv('MAIL_SMTP_PORT') ?: 587);

        $encryption = strtolower(trim((string) (getenv('MAIL_SMTP_ENCRYPTION') ?: 'tls')));
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'none') {
            $mail->SMTPSecure = '';
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom($fromEmail, getenv('MAIL_FROM_NAME') ?: 'CineNow Cinema');
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Xác thực đặt lại mật khẩu';

        $escape = static fn(string $value): string =>
            htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeName = $escape($name);
        $safeOtp = $escape($otp);
        $greetingName = $safeName !== '' ? ', ' . $safeName : '';

        $mail->Body = <<<HTML
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f4f7fb;font-family:Arial,sans-serif;color:#242424;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7fb;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 28px rgba(3,89,157,.10);">
        <tr><td style="background:linear-gradient(135deg,#03599d,#258dcf);padding:22px;text-align:center;color:#fff;">
          <div style="font-size:28px;font-weight:800;letter-spacing:1px;">CINENOW</div>
        </td></tr>
        <tr><td style="padding:34px;">
          <h1 style="margin:0 0 16px;font-size:22px;color:#03599d;">Xác thực đặt lại mật khẩu</h1>
          <p style="margin:0 0 14px;line-height:1.6;">Xin chào Quý khách{$greetingName}!</p>
          <p style="margin:0 0 20px;line-height:1.6;">CineNow nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p>
          <p style="margin:0 0 8px;font-weight:700;">Mã code xác thực mật khẩu của bạn là:</p>
          <div style="margin:10px 0 20px;text-align:center;background:#eef6fc;border:1px solid #d7eafa;border-radius:12px;padding:18px;font-size:32px;font-weight:800;letter-spacing:10px;color:#03599d;">{$safeOtp}</div>
          <p style="margin:0 0 8px;">Mã xác thực có hiệu lực trong 5 phút.</p>
          <p style="margin:0 0 8px;">Vui lòng không chia sẻ mã này với bất kỳ ai.</p>
          <p style="margin:18px 0 0;line-height:1.6;">Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email.</p>
          <p style="margin:24px 0 0;">Trân trọng,<br><strong>Đội ngũ CineNow.</strong></p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

        $mail->AltBody =
            "Xin chào Quý khách!\n\n"
            . "CineNow nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.\n\n"
            . "Mã code xác thực mật khẩu của bạn là: {$otp}\n\n"
            . "Mã xác thực có hiệu lực trong 5 phút.\n\n"
            . "Vui lòng không chia sẻ mã này với bất kỳ ai.\n\n"
            . "Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email.\n\n"
            . "Trân trọng,\nĐội ngũ CineNow.";

        $mail->send();
    }
}
