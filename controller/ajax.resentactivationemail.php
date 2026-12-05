<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    http_response_code(403);
    echo '<span class="text-danger">Session expired or login required.</span>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<span class="text-danger">Invalid request method.</span>';
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

if (!isset($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo '<span class="text-danger">Database connection unavailable.</span>';
    exit;
}

use App\Mail\MailerService;

$credentialid = (int) ($_POST['credentialid'] ?? 0);
$rawEmail = trim((string) ($_POST['email'] ?? ''));
$rawFullnames = trim((string) ($_POST['fullnames'] ?? ''));

if ($credentialid <= 0 || $rawEmail === '') {
    echo '<span class="text-danger">Missing credential ID or student email address.</span>';
    exit;
}

if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
    echo '<span class="text-danger">Invalid email address format.</span>';
    exit;
}

$activationcode = '';
$fmatnum = '';
$status = '';
$found = false;

$stmt = $link->prepare(
    'SELECT matnum, activationcode, status
     FROM tbl_studentcredentials
     WHERE credentialid = ?
     LIMIT 1'
);

if ($stmt) {
    $stmt->bind_param('i', $credentialid);
    $stmt->execute();

    $colMatnum = null;
    $colCode = null;
    $colStatus = null;
    $stmt->bind_result($colMatnum, $colCode, $colStatus);

    if ($stmt->fetch() === true) {
        $found = true;
        $fmatnum = trim((string) ($colMatnum ?? ''));
        $activationcode = trim((string) ($colCode ?? ''));
        $status = strtolower(trim((string) ($colStatus ?? '')));
    }

    $stmt->close();
}

if (!$found) {
    echo '<span class="text-danger">Student credential record not found.</span>';
    exit;
}

if ($status === 'active') {
    echo '<span class="text-info">This account is already active and does not need verification.</span>';
    exit;
}

// Ensure a non-empty activation code exists before generating the verification link
if ($activationcode === '') {
    $activationcode = bin2hex(random_bytes(16));
}

$safeCode = $link->real_escape_string($activationcode);
$safeEmail = $link->real_escape_string($rawEmail);
@$link->query(
    "UPDATE `tbl_studentcredentials`
     SET `email` = '{$safeEmail}', `activationcode` = '{$safeCode}'
     WHERE `credentialid` = {$credentialid}"
);

$displayName = $rawFullnames !== '' ? $rawFullnames : $fmatnum;
$mailer = new MailerService();
$appUrl = $mailer->getAppUrl();
$verifyUrl = $appUrl
    . '/controller/student.verifyaccount.php?m=' . urlencode($fmatnum)
    . '&code=' . urlencode($activationcode)
    . '&email=' . urlencode($rawEmail);

$eName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
$eMatnum = htmlspecialchars($fmatnum, ENT_QUOTES, 'UTF-8');
$eCode = htmlspecialchars($activationcode, ENT_QUOTES, 'UTF-8');
$eEmail = htmlspecialchars($rawEmail, ENT_QUOTES, 'UTF-8');
$eVerifyUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
$eAppUrl = htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8');
$yearNow = date('Y');

$subject = 'Account Activation | HIBMAT Online Result Platform';

$htmlBody = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Email Confirmation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style type="text/css">
        body, table, td, a {
            -ms-text-size-adjust: 100%;
            -webkit-text-size-adjust: 100%;
        }
        table, td {
            mso-table-rspace: 0pt;
            mso-table-lspace: 0pt;
        }
        body {
            width: 100% !important;
            height: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            background-color: #e9ecef;
            font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif;
        }
        table {
            border-collapse: collapse !important;
        }
        a {
            color: #1a82e2;
        }
    </style>
</head>
<body style="background-color: #e9ecef;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="center" valign="top" style="padding: 32px 24px 16px;">
                            <a href="' . $eAppUrl . '" target="_blank" style="display: inline-block; text-decoration: none; font-size: 20px; font-weight: 700; color: #0d47a1;">
                                HIBMAT Results Portal
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 32px 24px 0; border-top: 3px solid #d4dadf;">
                            <h1 style="margin: 0; font-size: 28px; font-weight: 700; line-height: 1.3;">Email Verification</h1>
                        </td>
                    </tr>
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 20px 24px; font-size: 16px; line-height: 24px;">
                            <p style="margin: 0;">
                                Dear <strong>' . $eName . '</strong>, you recently registered on the
                                <strong>HIBMAT Student Results Management Platform</strong> and requested a resend of your account verification email to
                                <strong>' . $eEmail . '</strong>. Please activate your account for matricule
                                <strong>[' . $eMatnum . ']</strong> by clicking the button below.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" bgcolor="#ffffff" style="padding: 12px 24px;">
                            <a href="' . $eVerifyUrl . '" target="_blank" style="display: inline-block; padding: 14px 32px; font-size: 16px; color: #ffffff; background-color: #1a82e2; text-decoration: none; border-radius: 6px; font-weight: 700;">
                                Verify Account
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 20px 24px; font-size: 14px; line-height: 22px; color: #4b5563;">
                            <p style="margin: 0 0 8px;">Activation Code: <strong>' . $eCode . '</strong></p>
                            <p style="margin: 0 0 8px;">If the button does not work, copy and paste this link into your browser:</p>
                            <p style="margin: 0; word-break: break-all;">
                                <a href="' . $eVerifyUrl . '" target="_blank">' . $eVerifyUrl . '</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 16px 24px 28px; font-size: 15px; line-height: 22px; border-bottom: 3px solid #d4dadf;">
                            <p style="margin: 0;"><strong>HIBMAT Academic Registry</strong></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td align="center" bgcolor="#e9ecef" style="padding: 24px;">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="center" style="padding: 6px 12px; font-size: 13px; line-height: 20px; color: #666;">
                            <p style="margin: 0;">
                                You received this email because an account activation email was requested for your HIBMAT Student Results Portal account (' . $eAppUrl . '). If you did not request this, you can safely ignore this message.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 6px 12px; font-size: 13px; line-height: 20px; color: #666;">
                            <p style="margin: 0;"><strong>HIBMAT, Buea — South West Region, Cameroon &copy; ' . $yearNow . '</strong></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

$altBody = "Dear {$displayName},\n\n"
    . "Activate your HIBMAT Student Results Portal account for matricule [{$fmatnum}] ({$rawEmail}) using this link:\n"
    . "{$verifyUrl}\n\n"
    . "Activation Code: {$activationcode}\n";

$mailResult = $mailer->send($rawEmail, $displayName, $subject, $htmlBody, $altBody);

if (file_exists(__DIR__ . '/../model/db.logs.php')) {
    include_once __DIR__ . '/../model/db.logs.php';
    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Student Credentials';
        $logs->datetime = date('Y-m-d H:i:s');
        $logs->userid = (int) $_SESSION['aid'];
        $logs->description = !empty($mailResult['ok'])
            ? "Resent activation email to {$rawEmail} for credential #{$credentialid} ({$fmatnum})"
            : "Failed resending activation email to {$rawEmail} for credential #{$credentialid} ({$fmatnum})";
        $logs->insert();
    }
}

if (!empty($mailResult['ok'])) {
    echo '<span class="text-success">Activation email was successfully resent to student.</span>';
    exit;
}

$errDetail = trim((string) ($mailResult['error'] ?? ''));
$failText = 'Email could not be sent to student due to technical issues';
if ($errDetail !== '') {
    $failText .= ': ' . htmlspecialchars($errDetail, ENT_QUOTES, 'UTF-8');
}
echo '<span class="text-danger">' . $failText . '</span>';
