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

$sessignup = is_array($_SESSION['sessignup'] ?? null) ? $_SESSION['sessignup'] : [];
$prefillPassToken = htmlspecialchars((string) ($sessignup['pass_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$prefillMatnum = htmlspecialchars((string) ($sessignup['matnum'] ?? ''), ENT_QUOTES, 'UTF-8');
$prefillEmail = htmlspecialchars((string) ($sessignup['email'] ?? ''), ENT_QUOTES, 'UTF-8');
$prefillTel = htmlspecialchars((string) ($sessignup['tel'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Student Account Registration | HUIB Results Portal">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng Leke P.">
    <title>Student Sign Up | HUIB Results Portal</title>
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
</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern 1-column navbar-floating footer-static bg-full-screen-image blank-page" data-open="click" data-menu="vertical-menu-modern" data-col="1-column">
    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-header row"></div>
            <div class="content-body">
                <section class="row flexbox-container" style="background-image:url('assets/campus.jpg'); background-size:cover; background-position:center;">
                    <div class="col-xl-9 col-lg-10 col-11 d-flex justify-content-center my-2">
                        <div class="card bg-authentication rounded-0 mb-0 w-100">
                            <div class="row m-0">
                                <!-- Left Guidance Column -->
                                <div class="col-lg-5 d-lg-flex d-none flex-column justify-content-center text-center px-2 py-3">
                                    <div>
                                        <img src="assets/img/huib-logo.jpeg" alt="HUIb Logo" style="max-width: 120px;">
                                        <h3 class="mt-1 mb-1">Student Portal Registration</h3>
                                        <p class="mb-2" style="color: #495057;">
                                            Activate your academic portal account to access semester results and official result slips.
                                        </p>
                                    </div>

                                    <div class="text-left p-1 rounded" style="background-color: #eef4ff; border-left: 4px solid #007bff;">
                                        <h6 class="font-weight-bold text-primary mb-50">
                                            <i class="feather icon-info mr-25"></i> Registration Guidelines
                                        </h6>
                                        <ul class="pl-1 mb-0 small" style="color: #343a40; line-height: 1.55;">
                                            <li class="mb-50">Enter a valid, unused <strong>Pass Token</strong> from your issued pass slip and check its expiry date.</li>
                                            <li class="mb-50">Watch out for digit <strong>0</strong> vs. letter <strong>O</strong> in your matricule number.</li>
                                            <li>Enter a valid email address you can access—your account activation link will be sent there.</li>
                                        </ul>
                                    </div>

                                    <div class="mt-2">
                                        <a href="faqs.php" class="btn btn-outline-primary btn-sm">
                                            <i class="feather icon-help-circle mr-25"></i> Read Student FAQs
                                        </a>
                                    </div>
                                </div>

                                <!-- Right Form Column -->
                                <div class="col-lg-7 col-12 p-0">
                                    <div class="card rounded-0 mb-0 px-2 py-1">
                                        <div class="card-header pb-50">
                                            <div class="card-title w-100">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <h3 class="mb-0" style="color:blue;">HUIB Results <span style="color:black;">Student</span> <span style="color:red;">Sign Up</span></h3>
                                                    <img src="assets/img/huib-logo.jpeg" alt="HUIb" class="d-lg-none" style="height: 36px;">
                                                </div>
                                                <p class="small mb-0 mt-50" style="color: #495057;">
                                                    Enter your pass token and student details below to create your account.
                                                </p>
                                                <hr class="mb-0" />
                                            </div>
                                        </div>

                                        <div class="card-content">
                                            <div class="card-body pt-1">
                                                <?php
                                                if (isset($_GET['emsg']) && $_GET['emsg'] !== '') {
                                                    $safeEmsg = htmlspecialchars((string)$_GET['emsg'], ENT_QUOTES, 'UTF-8');
                                                    echo '<div class="alert alert-danger mb-1" role="alert"><strong>' . $safeEmsg . '</strong></div>';
                                                } elseif (isset($_GET['msg']) && $_GET['msg'] !== '') {
                                                    $safeMsg = htmlspecialchars((string)$_GET['msg'], ENT_QUOTES, 'UTF-8');
                                                    echo '<div class="alert alert-success mb-1" role="alert"><strong>' . $safeMsg . '</strong></div>';
                                                }
?>

                                                <form action="controller/student.signup.php" method="post">
                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="text"
                                                               class="form-control text-uppercase"
                                                               name="pass_token"
                                                               id="signup-pass-token"
                                                               placeholder="Pass Token (e.g. HB-XXXX-XXXX-XXXX)"
                                                               value="<?php echo $prefillPassToken; ?>"
                                                               autocomplete="off"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-lock"></i>
                                                        </div>
                                                        <label for="signup-pass-token">Pass Token *</label>
                                                    </fieldset>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="text"
                                                               class="form-control"
                                                               name="matnum"
                                                               id="signup-matnum"
                                                               placeholder="Matricule Number"
                                                               value="<?php echo $prefillMatnum; ?>"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-hash"></i>
                                                        </div>
                                                        <label for="signup-matnum">Matricule Number *</label>
                                                    </fieldset>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="email"
                                                               class="form-control"
                                                               name="email"
                                                               id="signup-email"
                                                               placeholder="Email Address"
                                                               value="<?php echo $prefillEmail; ?>"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-mail"></i>
                                                        </div>
                                                        <label for="signup-email">Valid Email Address *</label>
                                                        <small class="form-text text-muted">An activation email will be forwarded to this address to verify your account.</small>
                                                    </fieldset>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="tel"
                                                               class="form-control"
                                                               name="tel"
                                                               id="signup-tel"
                                                               placeholder="Phone Number"
                                                               value="<?php echo $prefillTel; ?>"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-phone"></i>
                                                        </div>
                                                        <label for="signup-tel">Phone Number (numeric only) *</label>
                                                    </fieldset>

                                                    <div class="row">
                                                        <div class="col-md-6 col-12">
                                                            <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                                <input type="password"
                                                                       class="form-control pr-3"
                                                                       id="signup-password"
                                                                       name="password"
                                                                       placeholder="Password"
                                                                       minlength="6"
                                                                       required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-lock"></i>
                                                                </div>
                                                                <button type="button"
                                                                        class="password-toggle-icon"
                                                                        data-toggle="password"
                                                                        data-target="#signup-password"
                                                                        aria-label="Show password"
                                                                        aria-pressed="false">
                                                                    <i class="feather icon-eye"></i>
                                                                </button>
                                                                <label for="signup-password">Password *</label>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-md-6 col-12">
                                                            <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                                <input type="password"
                                                                       class="form-control pr-3"
                                                                       id="signup-cpassword"
                                                                       name="cpassword"
                                                                       placeholder="Confirm Password"
                                                                       data-password-match="#signup-password"
                                                                       data-password-feedback="#signup-password-match-msg"
                                                                       minlength="6"
                                                                       required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-lock"></i>
                                                                </div>
                                                                <button type="button"
                                                                        class="password-toggle-icon"
                                                                        data-toggle="password"
                                                                        data-target="#signup-cpassword"
                                                                        aria-label="Show password"
                                                                        aria-pressed="false">
                                                                    <i class="feather icon-eye"></i>
                                                                </button>
                                                                <label for="signup-cpassword">Confirm Password *</label>
                                                                <small id="signup-password-match-msg" class="d-block small" aria-live="polite"></small>
                                                            </fieldset>
                                                        </div>
                                                    </div>

                                                    <button id="btnloginsignup" type="submit" class="btn btn-primary btn-block">
                                                        Create &amp; Activate Account
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="login-footer px-2 pb-1">
                                            <div class="divider my-1">
                                                <div class="divider-text">ALREADY REGISTERED?</div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span>Have an active account? <a href="index.php" class="card-link font-weight-bold">Sign In</a></span>
                                                <a href="faqs.php" class="card-link">Need Help? FAQs</a>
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

    <!-- BEGIN: Page JS-->
    <script src="assets/js/auth-password-controls.js"></script>
    <!-- END: Page JS-->
</body>
<!-- END: Body-->

</html>
