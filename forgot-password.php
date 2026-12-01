<?php

require_once __DIR__ . '/bootstrap.php';

use App\Auth\AuthManager;
use App\Middleware\GuestMiddleware;
use App\Middleware\MiddlewareRunner;

$config = require __DIR__ . '/config/database.env.php';
$db = @mysqli_connect(
    $config['host'],
    $config['user'],
    $config['password'],
    $config['database'],
    (int) ($config['port'] ?? 3306)
);

if ($db) {
    $auth = new AuthManager($db);
    (new MiddlewareRunner())->run(
        [new GuestMiddleware($auth)],
        static fn () => null
    );
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$prefillAccount = htmlspecialchars((string) ($_GET['account'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Forgot Password | HUIB Results Portal">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng Leke P.">
    <title>Forgot Password | HUIB Results Portal</title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/huib-logo.jpeg">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,500,600" rel="stylesheet">

    <!-- BEGIN: Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/vendors.min.css">
    <!-- END: Vendor CSS-->

    <!-- BEGIN: Theme CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/css/bootstrap.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/bootstrap-extended.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/colors.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/components.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/dark-layout.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/semi-dark-layout.css">

    <!-- BEGIN: Page CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/css/core/menu/menu-types/vertical-menu.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/core/colors/palette-gradient.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/pages/authentication.css">
    <!-- END: Page CSS-->

    <!-- BEGIN: Custom CSS-->
    <link rel="stylesheet" type="text/css" href="assets/css/style.css">
    <!-- END: Custom CSS-->

    <style>
        .auth-full-bg {
            position: fixed;
            inset: 0;
            background-image: url('assets/campus.jpg');
            background-size: cover;
            background-position: center;
            z-index: 0;
            pointer-events: none;
        }
        .auth-page-layer {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            width: 100%;
        }
    </style>
</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern 1-column navbar-floating footer-static bg-full-screen-image blank-page" data-open="click" data-menu="vertical-menu-modern" data-col="1-column">
    <div class="auth-full-bg" aria-hidden="true"></div>

    <!-- BEGIN: Content-->
    <div class="app-content content auth-page-layer">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-header row"></div>
            <div class="content-body">
                <section class="row flexbox-container">
                    <div class="col-xl-8 col-11 d-flex justify-content-center my-2">
                        <div class="card bg-authentication rounded-0 mb-0 w-100">
                            <div class="row m-0">
                                <!-- Left Column -->
                                <div class="col-lg-6 d-lg-flex d-none flex-column justify-content-center text-center px-2 py-3">
                                    <div>
                                        <img src="assets/img/huib-logo.jpeg" alt="HUIb Logo" style="max-width: 120px;">
                                        <h3 class="mt-1 mb-1">Account Recovery</h3>
                                        <p class="mb-2" style="color: #495057;">
                                            Reset your password for the HUIB Academic Results &amp; Records Portal.
                                        </p>
                                    </div>

                                    <div class="text-left p-1 rounded" style="background-color: #eef4ff; border-left: 4px solid #007bff;">
                                        <h6 class="font-weight-bold text-primary mb-50">
                                            <i class="feather icon-shield mr-25"></i> How Recovery Works
                                        </h6>
                                        <ul class="pl-1 mb-0 small" style="color: #343a40; line-height: 1.55;">
                                            <li class="mb-50">Enter your <strong>matricule number</strong>, <strong>username</strong>, or <strong>registered email</strong>.</li>
                                            <li class="mb-50">We automatically locate your account and send password reset instructions to your registered email.</li>
                                            <li>Follow the link or code in your email to set a new password.</li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-lg-6 col-12 p-0">
                                    <div class="card rounded-0 mb-0 px-2 py-1">
                                        <div class="card-header pb-50">
                                            <div class="card-title w-100">
                                                <h3 class="mb-0" style="color:blue;">HUIB Results <span style="color:black;">Portal</span> <span style="color:red;">Forgot Password</span></h3>
                                                <p class="small mb-0 mt-50" style="color: #495057;">
                                                    Enter your matricule, username, or email to receive reset instructions.
                                                </p>
                                                <hr class="mb-0" />
                                            </div>
                                        </div>

                                        <div class="card-content">
                                            <div class="card-body pt-1">
                                                <?php
                                                if (isset($_GET['emsg']) && $_GET['emsg'] !== '') {
                                                    $safeEmsg = htmlspecialchars((string) $_GET['emsg'], ENT_QUOTES, 'UTF-8');
                                                    echo '<div class="alert alert-danger mb-1" role="alert"><strong>' . $safeEmsg . '</strong></div>';
                                                } elseif (isset($_GET['msg']) && $_GET['msg'] !== '') {
                                                    $safeMsg = htmlspecialchars((string) $_GET['msg'], ENT_QUOTES, 'UTF-8');
                                                    echo '<div class="alert alert-success mb-1" role="alert"><strong>' . $safeMsg . '</strong></div>';
                                                }
?>

                                                <form action="controller/forgot_password.php" method="post">
                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="text"
                                                               class="form-control"
                                                               name="username"
                                                               id="recovery-account"
                                                               value="<?php echo $prefillAccount; ?>"
                                                               placeholder="Matricule, Username, or Email"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-user"></i>
                                                        </div>
                                                        <label for="recovery-account">Matricule, Username, or Email *</label>
                                                    </fieldset>

                                                    <fieldset class="form-group mb-2">
                                                        <img src="captcha/captcha.php" alt="Captcha Image" class="mb-1 d-block" />
                                                        <input type="text" class="form-control" name="captcha" placeholder="Enter Security Code" required />
                                                    </fieldset>

                                                    <button type="submit" class="btn btn-primary btn-block">
                                                        Send Reset Instructions
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="login-footer px-2 pb-1">
                                            <div class="divider my-1">
                                                <div class="divider-text">NEED MORE HELP?</div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <a href="index.php" class="card-link font-weight-bold">&larr; Back to Sign In</a>
                                                <div>
                                                    <a href="signup.php" class="card-link mr-1">Sign Up</a>
                                                    <a href="faqs.php" class="card-link">FAQs</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <!-- END: Content-->

    <!-- BEGIN: Vendor JS-->
    <script src="app-assets/vendors/js/vendors.min.js"></script>
    <!-- BEGIN Vendor JS-->

    <!-- BEGIN: Theme JS-->
    <script src="app-assets/js/core/app-menu.js"></script>
    <script src="app-assets/js/core/app.js"></script>
    <script src="app-assets/js/scripts/components.js"></script>
    <!-- END: Theme JS-->
</body>
<!-- END: Body-->

</html>
