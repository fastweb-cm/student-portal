<?php

declare(strict_types=1);

namespace App\Mail;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

class MailerService
{
    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require __DIR__ . '/../../config/mail.env.php';
    }

    public function getAppUrl(): string
    {
        return rtrim((string) ($this->config['app_url'] ?? 'http://localhost:8081'), '/');
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $altBody = ''): array
    {
        $mail = new PHPMailer(true);

        try {
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = (string) ($this->config['host'] ?? '');
            $mail->SMTPAuth = true;
            $mail->Username = (string) ($this->config['username'] ?? '');
            $mail->Password = (string) ($this->config['password'] ?? '');

            $encryption = (string) ($this->config['encryption'] ?? 'ssl');
            if ($encryption === 'tls' || $encryption === 'starttls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl' || $encryption === 'smtps') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mail->Port = (int) ($this->config['port'] ?? 465);

            $fromAddress = (string) ($this->config['from_address'] ?? 'noreply@portal.hibmat.cm');
            $fromName = (string) ($this->config['from_name'] ?? 'HUIB Results Portal');

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);
            $mail->addReplyTo($fromAddress, $fromName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $altBody !== '' ? $altBody : trim(strip_tags($htmlBody));

            $mail->send();

            return ['ok' => true];
        } catch (MailException $e) {
            return [
                'ok' => false,
                'error' => $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok: bool, error?: string, activation_url: string}
     */
    public function sendStudentActivationEmail(
        string $toEmail,
        string $matnum,
        string $activationCode,
        string $studentName = ''
    ): array {
        $activationUrl = $this->getAppUrl()
            . '/controller/student.verifyaccount.php?m=' . urlencode($matnum)
            . '&code=' . urlencode($activationCode)
            . '&email=' . urlencode($toEmail);

        $safeName = htmlspecialchars($studentName !== '' ? $studentName : $matnum, ENT_QUOTES, 'UTF-8');
        $safeMatnum = htmlspecialchars($matnum, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($activationCode, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($activationUrl, ENT_QUOTES, 'UTF-8');
        $appName = htmlspecialchars((string) ($this->config['app_name'] ?? 'HUIB Results Portal'), ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Activate Your Portal Account</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#0d47a1;padding:20px 24px;color:#ffffff;">
                            <h2 style="margin:0;font-size:20px;">{$appName}</h2>
                            <p style="margin:4px 0 0;font-size:13px;opacity:0.9;">Student Account Activation</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px;font-size:15px;">Hello <strong>{$safeName}</strong>,</p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                Your portal registration for matricule <strong>{$safeMatnum}</strong> has been received. Click the button below to activate your account and access your academic records:
                            </p>
                            <p style="margin:24px 0;text-align:center;">
                                <a href="{$safeUrl}"
                                   style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:6px;font-size:14px;">
                                    Activate My Account
                                </a>
                            </p>
                            <p style="margin:0 0 8px;font-size:13px;color:#4b5563;">
                                Activation Code: <strong>{$safeCode}</strong>
                            </p>
                            <p style="margin:0 0 16px;font-size:12px;color:#6b7280;word-break:break-all;">
                                If the button does not work, copy and paste this link into your browser:<br>
                                <a href="{$safeUrl}" style="color:#0d6efd;">{$safeUrl}</a>
                            </p>
                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:20px 0;">
                            <p style="margin:0;font-size:12px;color:#6b7280;">
                                If you did not request this registration, please ignore this email or contact the portal administrator.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        $alt = "Hello {$studentName},\n\n"
            . "Activate your {$this->config['app_name']} account for matricule {$matnum} by opening this link:\n"
            . "{$activationUrl}\n\n"
            . "Activation Code: {$activationCode}\n";

        $subject = "Activate Your Portal Account ({$matnum})";
        $result = $this->send($toEmail, $studentName !== '' ? $studentName : $matnum, $subject, $html, $alt);
        $result['activation_url'] = $activationUrl;

        return $result;
    }

    /**
     * @return array{ok: bool, error?: string, reset_url: string}
     */
    public function sendPasswordResetEmail(
        string $toEmail,
        string $identifier,
        string $rawToken,
        string $recipientName = '',
        int $expiresMinutes = 30
    ): array {
        $resetUrl = $this->getAppUrl()
            . '/reset-password.php?token=' . urlencode($rawToken);

        $displayName = $recipientName !== '' ? $recipientName : $identifier;
        $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $safeId = htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $appName = htmlspecialchars((string) ($this->config['app_name'] ?? 'HUIB Results Portal'), ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Your Password</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#0d47a1;padding:20px 24px;color:#ffffff;">
                            <h2 style="margin:0;font-size:20px;">{$appName}</h2>
                            <p style="margin:4px 0 0;font-size:13px;opacity:0.9;">Password Reset Request</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 12px;font-size:15px;">Hello <strong>{$safeName}</strong>,</p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                                We received a password reset request for account <strong>{$safeId}</strong>. Click the button below to set a new password (valid for {$expiresMinutes} minutes):
                            </p>
                            <p style="margin:24px 0;text-align:center;">
                                <a href="{$safeUrl}"
                                   style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:6px;font-size:14px;">
                                    Reset Password
                                </a>
                            </p>
                            <p style="margin:0 0 16px;font-size:12px;color:#6b7280;word-break:break-all;">
                                If the button does not work, copy and paste this link into your browser:<br>
                                <a href="{$safeUrl}" style="color:#0d6efd;">{$safeUrl}</a>
                            </p>
                            <hr style="border:none;border-top:1px solid #e5e7eb;margin:20px 0;">
                            <p style="margin:0;font-size:12px;color:#6b7280;">
                                If you did not request a password reset, you can safely ignore this email. Your password will not change.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        $alt = "Hello {$displayName},\n\n"
            . "Reset your {$this->config['app_name']} password for {$identifier} using this link (valid for {$expiresMinutes} minutes):\n"
            . "{$resetUrl}\n\n"
            . "If you did not request this, ignore this email.\n";

        $subject = "Reset Your Portal Password ({$identifier})";
        $result = $this->send($toEmail, $displayName, $subject, $html, $alt);
        $result['reset_url'] = $resetUrl;

        return $result;
    }
}
