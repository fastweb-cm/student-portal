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

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$sessignup = is_array($_SESSION['sessignup'] ?? null) ? $_SESSION['sessignup'] : [];
$prefillPassToken = $e($sessignup['pass_token'] ?? '');
$prefillEnrollYear = (string) ($sessignup['enroll_year'] ?? '');
$prefillLastFour = $e($sessignup['last_four'] ?? '');
$prefillMatnum = $e($sessignup['matnum'] ?? '');
$prefillEmail = $e($sessignup['email'] ?? '');
$prefillTel = $e($sessignup['tel'] ?? '');
$prefillGender = strtoupper(trim((string) ($sessignup['gender'] ?? '')));
$prefillDob = $e($sessignup['dob'] ?? '');
$prefillPob = $e($sessignup['pob'] ?? '');
$prefillSelectedId = (int) ($sessignup['selected_student_id'] ?? 0);

$candidates = (isset($_GET['pick_student']) && is_array($_SESSION['signup_candidates'] ?? null))
    ? $_SESSION['signup_candidates']
    : [];
$showDuplicateModal = count($candidates) > 1;

$startYear = 2013;
$currentYear = (int) date('Y');
$enrollmentYears = range($currentYear, $startYear);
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

    <style>
    /* Photo covers the entire page, however tall the form is */
    html, body.bg-full-screen-image {
        min-height: 100%;
    }
    body.bg-full-screen-image {
        background: url('assets/campus.jpg') center center / cover no-repeat fixed !important;
    }

    /* Remove the theme's own backgrounds and spacing so the photo shows through */
    .app-content.content,
    .app-content .content-wrapper,
    .app-content .content-body {
        background: transparent !important;
        margin-left: 0 !important;
        padding: 0 !important;
    }

    /* Let the section grow with the form instead of being locked to one screen */
    .signup-bg-wrap {
        height: auto !important;
        min-height: 100vh;
        background: transparent;
        padding: 1.5rem 0;
    }
</style>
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
                <section class="row flexbox-container signup-bg-wrap m-0 align-items-center">
                    <div class="col-xl-9 col-lg-10 col-11 mx-auto my-3">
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
                                            <li class="mb-50">Select your <strong>Year of Enrollment</strong> and enter the <strong>last 4 digits</strong> of your matricule (for example, <code>2021</code> + <code>3530</code>).</li>
                                            <li class="mb-50">Provide your <strong>Gender</strong>, <strong>Date of Birth</strong>, and <strong>Place of Birth</strong> to complete your student record.</li>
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
                                                    Enter your pass token, matricule details, and biodata below to create your account.
                                                </p>
                                                <hr class="mb-0" />
                                            </div>
                                        </div>

                                        <div class="card-content">
                                            <div class="card-body pt-1">
                                                <?php
                                                if (isset($_GET['emsg']) && $_GET['emsg'] !== '') {
                                                    echo '<div class="alert alert-danger mb-1" role="alert"><strong>' . $e($_GET['emsg']) . '</strong></div>';
                                                } elseif (isset($_GET['msg']) && $_GET['msg'] !== '') {
                                                    echo '<div class="alert alert-success mb-1" role="alert"><strong>' . $e($_GET['msg']) . '</strong></div>';
                                                } elseif ($showDuplicateModal) {
                                                    echo '<div class="alert alert-warning mb-1" role="alert">Multiple legacy records matched that enrollment year and last 4 digits. Please select your record in the confirmation window.</div>';
                                                }
?>

                                                <form action="controller/student.signup.php" method="post">
                                                    <input type="hidden" name="selected_student_id" id="signup-selected-student-id" value="<?php echo $prefillSelectedId; ?>">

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

                                                    <div class="row">
                                                        <div class="col-md-5 col-12">
                                                            <div class="form-group">
                                                                <label for="signup-enroll-year" class="small font-weight-bold mb-25">Year of Enrollment *</label>
                                                                <select class="form-control"
                                                                        name="enroll_year"
                                                                        id="signup-enroll-year"
                                                                        required>
                                                                    <option value="">Select Enrollment Year</option>
                                                                    <?php foreach ($enrollmentYears as $yr): ?>
                                                                        <?php
                        $yrStr = (string) $yr;
                                                                        $yrSuffix = sprintf('%02d', $yr % 100);
                                                                        $selected = ($prefillEnrollYear === $yrStr || $prefillEnrollYear === $yrSuffix) ? ' selected' : '';
                                                                        ?>
                                                                        <option value="<?php echo $yrStr; ?>"<?php echo $selected; ?>>
                                                                            <?php echo $yrStr; ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                                <small class="form-text text-muted">Enrollment year (2013 &ndash; <?php echo $currentYear; ?>).</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-7 col-12">
                                                            <div class="form-group">
                                                                <label for="signup-last-four" class="small font-weight-bold mb-25">Last 4 Digits of Matricule *</label>
                                                                <input type="text"
                                                                       class="form-control"
                                                                       name="last_four"
                                                                       id="signup-last-four"
                                                                       placeholder="e.g. 3530"
                                                                       value="<?php echo $prefillLastFour; ?>"
                                                                       inputmode="numeric"
                                                                       pattern="\d{4}"
                                                                       maxlength="4"
                                                                       autocomplete="off"
                                                                       required>
                                                                <small class="form-text text-muted">Last 4 digits (e.g. <code>3530</code>).</small>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <input type="hidden" name="matnum" id="signup-matnum" value="<?php echo $prefillMatnum; ?>">

                                                    <div class="row">
                                                        <div class="col-md-4 col-12">
                                                            <div class="form-group">
                                                                <label for="signup-gender" class="small font-weight-bold mb-25">Gender *</label>
                                                                <select class="form-control"
                                                                        name="gender"
                                                                        id="signup-gender"
                                                                        required>
                                                                    <option value="">Select Gender</option>
                                                                    <option value="M"<?php echo $prefillGender === 'M' ? ' selected' : ''; ?>>Male</option>
                                                                    <option value="F"<?php echo $prefillGender === 'F' ? ' selected' : ''; ?>>Female</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4 col-12">
                                                            <div class="form-group">
                                                                <label for="signup-dob" class="small font-weight-bold mb-25">Date of Birth *</label>
                                                                <input type="text"
                                                                    class="form-control"
                                                                    name="dob"
                                                                    id="signup-dob"
                                                                    inputmode="numeric"
                                                                    placeholder="dd-mm-yyyy"
                                                                    pattern="\d{2}-\d{2}-\d{4}"
                                                                    maxlength="10"
                                                                    value="<?php echo htmlspecialchars((string) ($prefillDob ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                                    required>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4 col-12">
                                                            <div class="form-group">
                                                                <label for="signup-pob" class="small font-weight-bold mb-25">Place of Birth *</label>
                                                                <input type="text"
                                                                       class="form-control"
                                                                       name="pob"
                                                                       id="signup-pob"
                                                                       placeholder="e.g. Buea"
                                                                       value="<?php echo $prefillPob; ?>"
                                                                       maxlength="200"
                                                                       required>
                                                            </div>
                                                        </div>
                                                    </div>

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

    <?php if ($showDuplicateModal): ?>
    <!-- Legacy Matricule Disambiguation Modal -->
    <div class="modal fade" id="duplicateStudentModal" tabindex="-1" role="dialog" aria-labelledby="duplicateStudentModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form action="controller/student.signup.php" method="post" id="modalDuplicateForm">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title font-weight-bold" id="duplicateStudentModalLabel">
                            Confirm Your Student Record
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small mb-2" role="alert">
                            <strong>Legacy System Error:</strong> More than one matricule matches your enrollment year and last 4 digits. Please select your programme and matricule prefix below to confirm your record.
                        </div>

                        <input type="hidden" name="pass_token" value="<?php echo $prefillPassToken; ?>">
                        <input type="hidden" name="enroll_year" value="<?php echo $e($prefillEnrollYear); ?>">
                        <input type="hidden" name="last_four" value="<?php echo $prefillLastFour; ?>">
                        <input type="hidden" name="matnum" value="<?php echo $prefillMatnum; ?>">
                        <input type="hidden" name="gender" value="<?php echo $e($prefillGender); ?>">
                        <input type="hidden" name="dob" value="<?php echo $prefillDob; ?>">
                        <input type="hidden" name="pob" value="<?php echo $e($prefillPob); ?>">
                        <input type="hidden" name="email" value="<?php echo $prefillEmail; ?>">
                        <input type="hidden" name="tel" value="<?php echo $prefillTel; ?>">

                        <?php
$maskStudentName = static function (string $name): string {
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
    if ($name === '') {
        return 'S******';
    }
    $parts = explode(' ', $name);
    $maskedParts = [];
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $firstChars = mb_substr($part, 0, 3, 'UTF-8');
        $maskedParts[] = $firstChars . '***';
    }
    return implode(' ', $maskedParts);
};
        ?>

                        <div class="list-group mb-2">
                            <?php foreach ($candidates as $idx => $cand): ?>
    <?php
            $cId = (int) ($cand['studentid'] ?? 0);
                                $rawMat = trim((string) ($cand['matriculationno'] ?? ''));
                                $maskedMat = preg_replace('/\d{4}$/', '****', $rawMat) ?: '****';
                                $maskedName = $maskStudentName((string) ($cand['fullnames'] ?? ''));
                                $cProg = $e($cand['programme'] ?? '');
                                $cDept = $e($cand['department'] ?? '');
                                $cOpt = trim((string) ($cand['option'] ?? ''));
                                ?>
    <label class="list-group-item list-group-item-action d-flex align-items-start mb-0 cursor-pointer">
        <input type="radio"
               name="selected_student_id"
               value="<?php echo $cId; ?>"
               class="mt-1 mr-1"
               <?php echo ($idx === 0) ? 'checked' : ''; ?>
               required>
        <div class="w-100 small">
            <div class="d-flex justify-content-between align-items-center">
                <strong class="text-dark"><?php echo $e($maskedName); ?></strong>
                <span class="badge badge-primary"><?php echo $e($maskedMat); ?></span>
            </div>
            <div class="text-muted mt-25">
                <strong>Programme:</strong> <?php echo $cProg !== '' ? $cProg : 'N/A'; ?>
                <?php if ($cDept !== ''): ?> &bull; <strong>Dept:</strong> <?php echo $cDept; ?><?php endif; ?>
            </div>
            <?php if ($cOpt !== ''): ?>
                <div class="text-muted"><strong>Option:</strong> <?php echo $e($cOpt); ?></div>
            <?php endif; ?>
        </div>
    </label>
<?php endforeach; ?>
                        </div>

                        <div class="row mt-2">
    <div class="col-md-6 col-12">
        <fieldset class="form-label-group form-group position-relative has-icon-left mb-1">
            <input type="password"
                   class="form-control pr-3"
                   id="modal-password"
                   name="password"
                   placeholder="Re-enter Password"
                   minlength="6"
                   required>
            <div class="form-control-position">
                <i class="feather icon-lock"></i>
            </div>
            <button type="button"
                    class="password-toggle-icon"
                    data-toggle="password"
                    data-target="#modal-password"
                    aria-label="Show password"
                    aria-pressed="false">
                <i class="feather icon-eye"></i>
            </button>
            <label for="modal-password">Re-enter Password *</label>
        </fieldset>
    </div>
    <div class="col-md-6 col-12">
        <fieldset class="form-label-group form-group position-relative has-icon-left mb-1">
            <input type="password"
                   class="form-control pr-3"
                   id="modal-cpassword"
                   name="cpassword"
                   placeholder="Confirm Password"
                   data-password-match="#modal-password"
                   data-password-feedback="#modal-password-match-msg"
                   minlength="6"
                   required>
            <div class="form-control-position">
                <i class="feather icon-lock"></i>
            </div>
            <button type="button"
                    class="password-toggle-icon"
                    data-toggle="password"
                    data-target="#modal-cpassword"
                    aria-label="Show password"
                    aria-pressed="false">
                <i class="feather icon-eye"></i>
            </button>
            <label for="modal-cpassword">Confirm Password *</label>
            <small id="modal-password-match-msg" class="d-block small" aria-live="polite"></small>
        </fieldset>
    </div>
</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Back to Form</button>
                        <button type="submit" class="btn btn-primary btn-sm">Confirm Record &amp; Complete Sign Up</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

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
    <script>
        (function () {
            var yearSelect = document.getElementById('signup-enroll-year');
            var lastFourInput = document.getElementById('signup-last-four');
            var matnumHidden = document.getElementById('signup-matnum');
            var selectedIdHidden = document.getElementById('signup-selected-student-id');

            function syncMatnumPreview() {
                if (!yearSelect || !lastFourInput || !matnumHidden) {
                    return;
                }
                lastFourInput.value = lastFourInput.value.replace(/\D+/g, '').slice(0, 4);
                var yr = parseInt(yearSelect.value, 10);
                var digits = lastFourInput.value;
                if (!isNaN(yr) && digits.length === 4) {
                    var yy = String(yr % 100).padStart(2, '0');
                    matnumHidden.value = yy + '-' + digits;
                } else {
                    matnumHidden.value = digits;
                }
            }

            if (yearSelect) {
                yearSelect.addEventListener('change', function () {
                    if (selectedIdHidden) {
                        selectedIdHidden.value = '0';
                    }
                    syncMatnumPreview();
                });
            }
            if (lastFourInput) {
                lastFourInput.addEventListener('input', function () {
                    if (selectedIdHidden) {
                        selectedIdHidden.value = '0';
                    }
                    syncMatnumPreview();
                });
            }
            syncMatnumPreview();

            <?php if ($showDuplicateModal): ?>
            if (window.jQuery && typeof window.jQuery.fn.modal === 'function') {
                window.jQuery('#duplicateStudentModal').modal('show');
            }
            <?php endif; ?>
        })();
    </script>
    <!-- END: Page JS-->
</body>
<!-- END: Body-->

</html>
