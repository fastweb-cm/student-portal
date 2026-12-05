<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=students');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=students&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

use App\Mail\MailerService;

$credentialid = (int) ($_POST['credentialid'] ?? 0);
$rawEmail = trim((string) ($_POST['email'] ?? ''));
$rawTel = trim((string) ($_POST['tel'] ?? ''));

if ($credentialid <= 0 || $rawEmail === '') {
    header('Location: ../dashboard.php?m=students&emsg=' . urlencode('Invalid credential ID or email address.'));
    exit;
}

$email = $link->real_escape_string($rawEmail);
$tel = $link->real_escape_string($rawTel);

$sqlupdate = "UPDATE `tbl_studentcredentials`
              SET `email` = '{$email}', `tel` = '{$tel}'
              WHERE `credentialid` = {$credentialid}";
$resultu = @$link->query($sqlupdate);
$affectedAfterUpdate = ($resultu !== false) ? $link->affected_rows : 0;

// If status is still empty or signup, don't send any email because activation hasn't started
$currentStatus = '';
$sqlgetstatus = "SELECT `status` FROM `tbl_studentcredentials` WHERE `credentialid` = {$credentialid} LIMIT 1";
$resultst = @$link->query($sqlgetstatus);
if ($resultst instanceof mysqli_result) {
    $rst = $resultst->fetch_object();
    $resultst->free();
    if ($rst) {
        $currentStatus = trim((string) ($rst->status ?? ''));
    }
}

if ($currentStatus === 'signup' || $currentStatus === '') {
    header('Location: ../dashboard.php?m=students&msg=' . urlencode('Update was successful!'));
    exit;
}

// If there was a change, set status to activate and notify student via MailerService
if ($affectedAfterUpdate > 0) {
    $updatestatus = "UPDATE `tbl_studentcredentials` SET `status` = 'activate' WHERE `credentialid` = {$credentialid}";
    @$link->query($updatestatus);

    $fmatnum = '';
    $factivationcode = '';
    $fullnames = '';

    $sqlstud = "SELECT a.matnum, a.email, a.activationcode, b.fullnames
                FROM `tbl_studentcredentials` a
                LEFT JOIN `tbl_uploadstudents` b ON a.matnum = b.matriculationno
                WHERE a.credentialid = {$credentialid}
                LIMIT 1";
    $resultstud = @$link->query($sqlstud);
    if ($resultstud instanceof mysqli_result) {
        $rstud = $resultstud->fetch_object();
        $resultstud->free();
        if ($rstud) {
            $fmatnum = (string) ($rstud->matnum ?? '');
            $factivationcode = (string) ($rstud->activationcode ?? '');
            $fullnames = (string) ($rstud->fullnames ?? '');
        }

        if ($factivationcode === '') {
            $factivationcode = bin2hex(random_bytes(16));
            $safeCode = $link->real_escape_string($factivationcode);
            @$link->query(
                "UPDATE `tbl_studentcredentials`
                SET `activationcode` = '{$safeCode}'
                WHERE `credentialid` = {$credentialid}"
            );
        }
    }

    $mailer = new MailerService();
    $appUrl = $mailer->getAppUrl();
    $verifyUrl = $appUrl
        . '/controller/student.verifyaccount.php?m=' . urlencode($fmatnum)
        . '&code=' . urlencode($factivationcode)
        . '&email=' . urlencode($rawEmail);

    $safeFullnames = htmlspecialchars($fullnames !== '' ? $fullnames : $fmatnum, ENT_QUOTES, 'UTF-8');
    $safeEmail = htmlspecialchars($rawEmail, ENT_QUOTES, 'UTF-8');
    $safeMatnum = htmlspecialchars($fmatnum, ENT_QUOTES, 'UTF-8');
    $safeVerifyUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
    $safeAppUrl = htmlspecialchars($appUrl, ENT_QUOTES, 'UTF-8');
    $yearNow = date('Y');

    $subject = 'Account Activation | HIBMAT Online Result Platform';

    $htmlBody = <<<HTML
<!DOCTYPE html>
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
        img {
            -ms-interpolation-mode: bicubic;
            height: auto;
            line-height: 100%;
            text-decoration: none;
            border: 0;
            outline: none;
        }
        body {
            width: 100% !important;
            height: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            background-color: #e9ecef;
            font-family: 'Source Sans Pro', Helvetica, Arial, sans-serif;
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
    <div style="display: none; max-width: 0; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #fff; opacity: 0;">
        Verifying your email ownership
    </div>
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="center" valign="top" style="padding: 32px 24px 16px;">
                            <a href="{$safeAppUrl}" target="_blank" style="display: inline-block; text-decoration: none; font-size: 20px; font-weight: 700; color: #0d47a1;">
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
                                Dear <strong>{$safeFullnames}</strong>, the email associated with your account on the
                                <strong>HIBMAT Student Results Management Platform</strong> has been updated by the System Admin to
                                <strong>{$safeEmail}</strong>. Because of this change, please verify your account for matricule
                                <strong>[{$safeMatnum}]</strong> by clicking the button below.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" bgcolor="#ffffff" style="padding: 12px 24px;">
                            <a href="{$safeVerifyUrl}" target="_blank" style="display: inline-block; padding: 14px 32px; font-size: 16px; color: #ffffff; background-color: #1a82e2; text-decoration: none; border-radius: 6px; font-weight: 700;">
                                Verify Account
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 20px 24px; font-size: 14px; line-height: 22px; color: #4b5563;">
                            <p style="margin: 0 0 8px;">If the button does not work, copy and paste this link into your browser:</p>
                            <p style="margin: 0; word-break: break-all;">
                                <a href="{$safeVerifyUrl}" target="_blank">{$safeVerifyUrl}</a>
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
                                You received this email because the System Admin updated the email on your HIBMAT Student Results Portal account ({$safeAppUrl}). If you did not request this, contact the administrator.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 6px 12px; font-size: 13px; line-height: 20px; color: #666;">
                            <p style="margin: 0;"><strong>HIBMAT, Buea — South West Region, Cameroon &copy; {$yearNow}</strong></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

    $altBody = "Dear {$safeFullnames},\n\n"
        . "Your HIBMAT Student Results Portal email has been updated to {$rawEmail} for matricule [{$fmatnum}].\n"
        . "Verify your account here:\n{$verifyUrl}\n";

    $mailResult = $mailer->send(
        $rawEmail,
        $fullnames !== '' ? $fullnames : $fmatnum,
        $subject,
        $htmlBody,
        $altBody
    );

    if (file_exists(__DIR__ . '/../model/db.logs.php')) {
        include_once __DIR__ . '/../model/db.logs.php';
        if (class_exists('logs')) {
            $logs = new logs();
            $logs->category = 'Student Credentials';
            $logs->datetime = date('Y-m-d H:i:s');
            $logs->userid = (int) $_SESSION['aid'];
            $logs->description = $mailResult['ok']
                ? "Updated credential #{$credentialid} ({$fmatnum}) email to {$rawEmail}; verification email sent"
                : "Updated credential #{$credentialid} ({$fmatnum}) email to {$rawEmail}; email failed";
            $logs->insert();
        }
    }

    if (!empty($mailResult['ok'])) {
        header('Location: ../dashboard.php?m=students&msg=' . urlencode('Email was successfully sent to student'));
        exit;
    }

    $errDetail = trim((string) ($mailResult['error'] ?? ''));
    $failMsg = 'Email could not be sent to student due to technical issues';
    if ($errDetail !== '') {
        $failMsg .= ': ' . $errDetail;
    }

    header('Location: ../dashboard.php?m=students&emsg=' . urlencode($failMsg));
    exit;
}

header('Location: ../dashboard.php?m=students&msg=' . urlencode('No change was made'));
exit;
