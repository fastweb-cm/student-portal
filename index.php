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
}
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="HUIB Online Results & Records Portal">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng Leke P.">
    <title>Sign In | HUIB Results Portal</title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/huib-logo.png">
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
        .auth-brand-logo {
            max-width: 170px;
            max-height: 170px;
            width: auto;
            height: auto;
            object-fit: contain;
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
                                <!-- Left column -->
                                <div class="col-lg-6 d-lg-block d-none text-center align-self-center px-1 py-0">
                                    <img src="assets/img/huib-logo.png" alt="HUIB LOGO" class="img-fluid auth-brand-logo mx-auto d-block">
                                    <h3 class="mt-1">Academic Results &amp; Records Portal</h3>
                                    <p class="px-2 mb-0" style="color: #495057;">Continuous assessment, examination marks, and official result slips.</p>
                                </div>
                                <div class="col-lg-6 col-12 p-0">
                                    <div class="card rounded-0 mb-0 px-2">
                                        <div class="card-header pb-1">
                                            <div class="card-title">
                                                <h3 class="mb-0" style="color:blue;">HUIB Results <span style="color:black;">Portal</span> <span style="color:red;">Sign In</span></h3>
                                                <hr />
                                            </div>
                                        </div>

                                        <?php
                                        $prefillUsername = htmlspecialchars((string) ($_GET['username'] ?? ''), ENT_QUOTES, 'UTF-8');
if (isset($_GET['emsg']) && $_GET['emsg'] !== '') {
    $safeEmsg = htmlspecialchars((string) $_GET['emsg'], ENT_QUOTES, 'UTF-8');
    echo '<div class="alert alert-danger mb-1" role="alert"><strong>' . $safeEmsg . '</strong></div>';
} elseif (isset($_GET['msg']) && $_GET['msg'] !== '') {
    $safeMsg = htmlspecialchars((string) $_GET['msg'], ENT_QUOTES, 'UTF-8');
    echo '<div class="alert alert-success mb-1" role="alert"><strong>' . $safeMsg . '</strong></div>';
}
?>

                                        <div class="card-content">
                                            <div class="card-body pt-1">
                                                <form action="controller/action_login.php" method="post">
                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="text"
                                                               class="form-control"
                                                               name="username"
                                                               id="user-name"
                                                               value="<?php echo $prefillUsername; ?>"
                                                               placeholder="Username, Matricule, or Email"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-user"></i>
                                                        </div>
                                                        <label for="user-name">Username, Matricule, or Email</label>
                                                    </fieldset>

                                                    <fieldset class="form-label-group position-relative has-icon-left">
                                                        <input type="password"
                                                               class="form-control pr-3"
                                                               id="user-password"
                                                               name="pwd"
                                                               placeholder="Password"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-lock"></i>
                                                        </div>
                                                        <button type="button"
                                                                class="password-toggle-icon"
                                                                data-toggle="password"
                                                                data-target="#user-password"
                                                                aria-label="Show password"
                                                                aria-pressed="false">
                                                            <i class="feather icon-eye"></i>
                                                        </button>
                                                        <label for="user-password">Password</label>
                                                    </fieldset>

                                                    <div class="form-group d-flex justify-content-between align-items-center">
                                                        <fieldset class="checkbox mb-0">
                                                            <div class="vs-checkbox-con vs-checkbox-primary">
                                                                <input type="checkbox" name="remember_me" id="remember-me" value="1">
                                                                <span class="vs-checkbox">
                                                                    <span class="vs-checkbox--check">
                                                                        <i class="vs-icon feather icon-check"></i>
                                                                    </span>
                                                                </span>
                                                                <span>Remember me</span>
                                                            </div>
                                                        </fieldset>
                                                        <div class="text-right">
                                                            <a href="forgot-password.php" class="card-link">Forgot Password?</a>
                                                        </div>
                                                    </div>

                                                    <fieldset class="form-group mb-2">
                                                        <img src="captcha/captcha.php" alt="Captcha Image" class="mb-1 d-block" />
                                                        <input type="text" class="form-control" name="captcha" placeholder="Enter Security Code" required />
                                                    </fieldset>

                                                    <button type="submit" class="btn btn-primary float-left btn-inline col-12">Login</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="login-footer px-2 pb-2">
                                            <div class="divider my-1">
                                                <div class="divider-text">STUDENT ACCESS</div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span>New student? <a href="signup.php" class="card-link font-weight-bold">Sign Up</a></span>
                                                <a href="faqs.php" class="card-link">FAQs</a>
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
    <script src="app-assets/js/scripts/forms/select/form-select2.js"></script>
    <!-- END: Theme JS-->

    <!-- BEGIN: Page JS-->
    <script src="assets/js/auth-password-controls.js"></script>
    <!-- END: Page JS-->
</body>
<!-- END: Body-->

</html>
