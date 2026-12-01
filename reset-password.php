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

$token = htmlspecialchars((string) ($_GET['token'] ?? $_GET['code'] ?? ''), ENT_QUOTES, 'UTF-8');
$prefillAccount = htmlspecialchars((string) ($_GET['account'] ?? ''), ENT_QUOTES, 'UTF-8');
$selectedType = strtolower(trim((string) ($_GET['type'] ?? 'student')));
if (!in_array($selectedType, ['student', 'staff'], true)) {
    $selectedType = 'student';
}
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Reset Password | HUIB Results Portal">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng Leke P.">
    <title>Reset Password | HUIB Results Portal</title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/buib-logo.png">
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
                    <div class="col-xl-8 col-11 d-flex justify-content-center my-2">
                        <div class="card bg-authentication rounded-0 mb-0 w-100">
                            <div class="row m-0">
                                <!-- Left Column -->
                                <div class="col-lg-6 d-lg-flex d-none flex-column justify-content-center text-center px-2 py-3">
                                    <div>
                                        <img src="assets/img/buib-logo.png" alt="BUIB Logo" style="max-width: 120px;">
                                        <h3 class="mt-1 mb-1">Set New Password</h3>
                                        <p class="mb-2" style="color: #495057;">
                                            Choose a strong new password to regain access to your portal account.
                                        </p>
                                    </div>

                                    <div class="text-left p-1 rounded" style="background-color: #eef4ff; border-left: 4px solid #007bff;">
                                        <h6 class="font-weight-bold text-primary mb-50">
                                            <i class="feather icon-lock mr-25"></i> Password Tips
                                        </h6>
                                        <ul class="pl-1 mb-0 small" style="color: #343a40; line-height: 1.55;">
                                            <li class="mb-50">Use at least 8 characters and avoid reusing old passwords.</li>
                                            <li class="mb-50">Reset tokens expire after a short window for your security.</li>
                                            <li>If your link expired, request a fresh one from Forgot Password.</li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-lg-6 col-12 p-0">
                                    <div class="card rounded-0 mb-0 px-2 py-1">
                                        <div class="card-header pb-50">
                                            <div class="card-title w-100">
                                                <h3 class="mb-0" style="color:blue;">HUIB Results <span style="color:black;">Portal</span> <span style="color:red;">Reset Password</span></h3>
                                                <p class="small mb-0 mt-50" style="color: #495057;">
                                                    Enter your reset code/token and set your new password below.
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

                                                <form action="controller/action.resetpwd.php" method="post">
                                                    <input type="hidden" name="account_type" value="<?php echo htmlspecialchars($selectedType, ENT_QUOTES, 'UTF-8'); ?>">

                                                    <?php if ($prefillAccount !== ''): ?>
                                                        <input type="hidden" name="account" value="<?php echo $prefillAccount; ?>">
                                                    <?php else: ?>
                                                        <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                            <input type="text"
                                                                   class="form-control"
                                                                   name="account"
                                                                   id="reset-account"
                                                                   placeholder="Matricule, Username, or Email"
                                                                   required>
                                                            <div class="form-control-position">
                                                                <i class="feather icon-user"></i>
                                                            </div>
                                                            <label for="reset-account">Matricule, Username, or Email *</label>
                                                        </fieldset>
                                                    <?php endif; ?>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="text"
                                                               class="form-control"
                                                               name="token"
                                                               id="reset-token"
                                                               value="<?php echo $token; ?>"
                                                               placeholder="Reset Token / Code"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-key"></i>
                                                        </div>
                                                        <label for="reset-token">Reset Token / Code *</label>
                                                    </fieldset>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="password"
                                                               class="form-control pr-3"
                                                               name="password"
                                                               id="new-password"
                                                               placeholder="New Password"
                                                               minlength="6"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-lock"></i>
                                                        </div>
                                                        <button type="button"
                                                                class="password-toggle-icon"
                                                                data-toggle="password"
                                                                data-target="#new-password"
                                                                aria-label="Show password"
                                                                aria-pressed="false">
                                                            <i class="feather icon-eye"></i>
                                                        </button>
                                                        <label for="new-password">New Password *</label>
                                                    </fieldset>

                                                    <fieldset class="form-label-group form-group position-relative has-icon-left">
                                                        <input type="password"
                                                               class="form-control pr-3"
                                                               name="cpassword"
                                                               id="confirm-new-password"
                                                               placeholder="Confirm New Password"
                                                               minlength="6"
                                                               required>
                                                        <div class="form-control-position">
                                                            <i class="feather icon-lock"></i>
                                                        </div>
                                                        <button type="button"
                                                                class="password-toggle-icon"
                                                                data-toggle="password"
                                                                data-target="#confirm-new-password"
                                                                aria-label="Show password"
                                                                aria-pressed="false">
                                                            <i class="feather icon-eye"></i>
                                                        </button>
                                                        <label for="confirm-new-password">Confirm New Password *</label>
                                                    </fieldset>

                                                    <button type="submit" class="btn btn-primary btn-block">
                                                        Update Password
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="login-footer px-2 pb-1">
                                            <div class="divider my-1">
                                                <div class="divider-text">ACCOUNT ACCESS</div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <a href="index.php" class="card-link font-weight-bold">&larr; Back to Sign In</a>
                                                <a href="forgot-password.php" class="card-link">Request New Code</a>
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
