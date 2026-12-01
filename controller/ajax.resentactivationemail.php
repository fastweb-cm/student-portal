<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}
include('../model/rcs_config.php');
if ($_POST) {
    $credentialid = (int)$_POST['credentialid'];
    $email = mysqli_real_escape_string($link, $_POST['email']);
    $fullnames = mysqli_real_escape_string($link, $_POST['fullnames']);

    //echo $credentialid . $password;
    $sqlupdate = "select matnum, activationcode, status from tbl_studentcredentials  where credentialid='$credentialid'";

    $resultu = mysqli_query($link, $sqlupdate);
    $ru = mysqli_fetch_object($resultu);
    $activationcode = $ru->activationcode;
    $fmatnum = $ru->matnum;
    $status = $ru->status;
    if ($status == 'active') {
        //no need to sent activiation
        echo 'This account is already active, and cannot be verified again.';
        exit;
    }

    //if there was a change, send an email to student to notify
    if (mysqli_affected_rows($link) > 0) {
        $_emailTo = $email;
        $_emailToName = $fullnames;
        $_subject = 'Account Activation |HUIb Online Result Platform';

        //start of construction of email message
        $msg = '';

        $matnum = $fmatnum;
        $code = $activationcode;
        $fullname = $fullnames;

        $msg = '';

        $msg .= '
<!DOCTYPE html>
<html>

<head>

    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Email Confirmation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style type="text/css">
        /**
   * Google webfonts. Recommended to include the .woff version for cross-client compatibility.
   */
        @media screen {
            @font-face {
                font-family: \'Source Sans Pro\';
                font-style: normal;
                font-weight: 400;
                src: local(\'Source Sans Pro Regular\'), local(\'SourceSansPro-Regular\'), url(https://fonts.gstatic.com/s/sourcesanspro/v10/ODelI1aHBYDBqgeIAH2zlBM0YzuT7MdOe03otPbuUS0.woff) format(\'woff\');
            }

            @font-face {
                font-family: \'Source Sans Pro\';
                font-style: normal;
                font-weight: 700;
                src: local(\'Source Sans Pro Bold\'), local(\'SourceSansPro-Bold\'), url(https://fonts.gstatic.com/s/sourcesanspro/v10/toadOcfmlt9b38dHJxOBGFkQc6VGVFSmCnC_l7QZG60.woff) format(\'woff\');
            }
        }

        /**
   * Avoid browser level font resizing.
   * 1. Windows Mobile
   * 2. iOS / OSX
   */
        body,
        table,
        td,
        a {
            -ms-text-size-adjust: 100%;
            /* 1 */
            -webkit-text-size-adjust: 100%;
            /* 2 */
        }

        /**
   * Remove extra space added to tables and cells in Outlook.
   */
        table,
        td {
            mso-table-rspace: 0pt;
            mso-table-lspace: 0pt;
        }

        /**
   * Better fluid images in Internet Explorer.
   */
        img {
            -ms-interpolation-mode: bicubic;
        }

        /**
   * Remove blue links for iOS devices.
   */
        a[x-apple-data-detectors] {
            font-family: inherit !important;
            font-size: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
            color: inherit !important;
            text-decoration: none !important;
        }

        /**
   * Fix centering issues in Android 4.4.
   */
        div[style*="margin: 16px 0;"] {
            margin: 0 !important;
        }

        body {
            width: 100% !important;
            height: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        /**
   * Collapse table borders to avoid space between cells.
   */
        table {
            border-collapse: collapse !important;
        }

        a {
            color: #1a82e2;
        }

        img {
            height: auto;
            line-height: 100%;
            text-decoration: none;
            border: 0;
            outline: none;
        }
    </style>

</head>';

        $msg .= '

<body style="background-color: #e9ecef;">
    <!-- start preheader -->
    <div class="preheader" style="display: none; max-width: 0; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #fff; opacity: 0;">
        Verifying your Email ownership
    </div>
    <!-- end preheader -->

    <!-- start body -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%">

        <!-- start logo -->
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <!--[if (gte mso 9)|(IE)]>
        <table align="center" border="0" cellpadding="0" cellspacing="0" width="600">
        <tr>
        <td align="center" valign="top" width="600">
        <![endif]-->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="center" valign="top" style="padding: 36px 24px;">
                            <a href="https://myresult.biakahc.org" target="_blank" style="display: inline-block;">
                                <img src="https://myresult.biakahc.org/huib-logo.jpeg" alt="HUIb" border="0" width="60" style="display: block; width: 60px; max-width: 60px; min-width: 60px;">
                            </a>
                        </td>
                    </tr>
                </table>
                <!--[if (gte mso 9)|(IE)]>
        </td>
        </tr>
        </table>
        <![endif]-->
            </td>
        </tr>
        <!-- end logo -->

        <!-- start hero -->
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <!--[if (gte mso 9)|(IE)]>
        <table align="center" border="0" cellpadding="0" cellspacing="0" width="600">
        <tr>
        <td align="center" valign="top" width="600">
        <![endif]-->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 36px 24px 0; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; border-top: 3px solid #d4dadf;">
                            <h1 style="margin: 0; font-size: 32px; font-weight: 700; letter-spacing: -1px; line-height: 48px;">Email Verification</h1>
                        </td>
                    </tr>
                </table>
                <!--[if (gte mso 9)|(IE)]>
        </td>
        </tr>
        </table>
        <![endif]-->
            </td>
        </tr>
        <!-- end hero -->

        <!-- start copy block -->
        <tr>
            <td align="center" bgcolor="#e9ecef">
                <!--[if (gte mso 9)|(IE)]>
        <table align="center" border="0" cellpadding="0" cellspacing="0" width="600">
        <tr>
        <td align="center" valign="top" width="600">
        <![endif]-->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">

                    <!-- start copy -->
                    <tr>
                        <td align="left" bgcolor="#ffffff" style="padding: 24px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 24px;">
                            <p style="margin: 0;">Dear <b>' . $fullname . '</b>. You recently registered on <b>HUIb Student\'s results Management Platform</b> and requested for a resend of your Account Verification Email. Please to activate your account for the matricule number <b>[' . $matnum . ']</b>, click the [Verify Account] button below.
                                If you did not initiate the request, contact us at myresult@biakahc.org for your complaint.</p>
                        </td>
                    </tr>
                    <!-- end copy -->

                    <!-- start button -->
                    <tr>
                        <td align="left" bgcolor="#ffffff">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td align="center" bgcolor="#ffffff" style="padding: 12px;">
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            
                                
                                                    <!-- start button -->
                                                    <tr>
                                                        <td align="left" bgcolor="#ffffff">
                                                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                                                <tr>
                                                                    <td align="center" bgcolor="#ffffff" style="padding: 12px;">
                                                                        <table border="0" cellpadding="0" cellspacing="0">
                                                                            <tr>
                                                                                <td align="center" bgcolor="#1a82e2" style="border-radius: 6px;">
                                                                                    <a href="https://myresult.biakahc.org/controller/student.verifyaccount.php?m=' . $matnum . '&code=' . $code . '&email=' . $email . '" target="_blank" style="display: inline-block; padding: 16px 36px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 16px; color: #ffffff; text-decoration: none; border-radius: 6px;">Verify Account</a>
                                                                                </td>
                                                                            </tr>
                                                                        </table>
                                                                    </td>
                                                                </tr>
                                                            </table>
                                                        </td>
                                                    </tr>
                                                    <!-- end button -->
                                
                                                    <!-- start copy -->
                                                    <tr>
                                                        <td align="left" bgcolor="#ffffff" style="padding: 24px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 24px;">
                                                            <p style="margin: 0;">If that does not work, copy and paste the following link in your browser:</p>
                                                            <p style="margin: 0;"><a href="https://myresult.biakahc.org/controller/student.verifyaccount.php?m=' . $matnum . '&code=' . $code . '&email=' . $email . '" target="_blank">https://myresult.biakahc.org/controller/student.verifyaccount.php?m=' . $matnum . '&code=' . $code . '&email=' . $email . '</a></p>
                                                        </td>
                                                    </tr>
                                                    <!-- end copy -->
                                
                                                    <!-- start copy -->
                                                    <tr>
                                                        <td align="left" bgcolor="#ffffff" style="padding: 24px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 24px; border-bottom: 3px solid #d4dadf">
                                                            <p style="margin: 0;"><b>Cheers</b></p>
                                                        </td>
                                                    </tr>
                                                    <!-- end copy -->
                                
                                                </table>
                                                <!--[if (gte mso 9)|(IE)]>
                                        </td>
                                        </tr>
                                        </table>
                                        <![endif]-->
                                            </td>
                                        </tr>
                                        <!-- end copy block -->
                                
                                        <!-- start footer -->
                                        <tr>
                                            <td align="center" bgcolor="#e9ecef" style="padding: 24px;">
                                                <!--[if (gte mso 9)|(IE)]>
                                        <table align="center" border="0" cellpadding="0" cellspacing="0" width="600">
                                        <tr>
                                        <td align="center" valign="top" width="600">
                                        <![endif]-->
                                                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px;">
                                
                                                    <!-- start permission -->
                                                    <tr>
                                                        <td align="center" bgcolor="#e9ecef" style="padding: 12px 24px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 14px; line-height: 20px; color: #666;">
                                                            <p style="margin: 0;">You received this email because we received a request for Sign Up for an account on the HUIb Student\'s Results Platform (https://myresult.biakahc.org).
                                                                If you didn\'t make this request you can safely delete this email.</p>
                                                        </td>
                                                    </tr>
                                                    <!-- end permission -->
                                
                                                    <!-- start unsubscribe -->
                                                    <tr>
                                                        <td align="center" bgcolor="#e9ecef" style="padding: 12px 24px; font-family: \'Source Sans Pro\', Helvetica, Arial, sans-serif; font-size: 14px; line-height: 20px; color: #666;">
                                
                                                            <p style="margin: 0;"><b>Biaka University Instute of Buea, S.W. Region Buea - Cameroon.</b></p>
                                                        </td>
                                                    </tr>
                                                    <!-- end unsubscribe -->
                                
                                                </table>
                                                <!--[if (gte mso 9)|(IE)]>
                                        </td>
                                        </tr>
                                        </table>
                                        <![endif]-->
                                            </td>
                                        </tr>
                                        <!-- end footer -->
                                
                                    </table>
                                    <!-- end body -->
                                </body>
                                </html>
                                <center><b>
                                        HUIb &nbsp;' . date('Y') . '</b>
                                </center>';

        //end of construction of email message

        $_htmlmessage = $msg;

        include('../../tools/PHPMailer/sendthis.php');
        //include("../tools/PHPMailer/sendthis.php");

        if ($successmsg == 'success') {
            $mailsent = ' Email was Successfully sent to student';
        } else {
            $mailsent = ' Email could not be sent to student due to technical issues';
        }
    }
    echo $mailsent;
}
