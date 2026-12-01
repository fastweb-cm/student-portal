<?php

require_once __DIR__ . '/bootstrap.php';
include_once __DIR__ . '/config/rcs_config.php'; // provides db connection $link

use App\Auth\AuthManager;
use App\Middleware\AuthMiddleware;
use App\Middleware\MiddlewareRunner;
use App\Middleware\PermissionMiddleware;

$auth = new AuthManager($link);
$gate = $auth->gate();

$m = strtolower(trim((string) ($_GET['m'] ?? '')));
if ($m === 'dashboard') {
    $m = '';
}
if ($m !== '' && !preg_match('/^[a-z0-9_-]+$/', $m)) {
    $m = '__invalid__';
}

$routePermissions = [
    ''               => 'dashboard.view',
    'students'       => 'students.view',
    'uploadstudents' => 'students.manage',
    'credentials'    => 'students.credentials',
    'complaints'     => ['complaints.manage', 'complaints.view_own', 'complaints.create'],
    'resultslips'    => ['results.view_slips', 'results.view_own'],
    'uploadmarks'    => 'marks.upload',
    'restricted'     => 'students.restrict',
    'acadtermyear'   => 'system.config',
    'editprofile'    => 'profile.edit',
    'logs'           => 'system.logs',
];

$requiredPermissions = $routePermissions[$m] ?? 'dashboard.view';

$title = 'My Dashboard';
$subtitle = 'Dashboard';
$pendingcomplaints = 0;
$contentView = null;
$renderInlineStudentHome = false;

(new MiddlewareRunner())->run(
    [
        new AuthMiddleware($auth, 'index.php'),
        new PermissionMiddleware($auth, $requiredPermissions, 'dashboard.php'),
    ],
    static function () use (
        $link,
        $gate,
        $m,
        &$title,
        &$subtitle,
        &$pendingcomplaints,
        &$contentView,
        &$renderInlineStudentHome
    ): void {
        switch ($m) {
            case 'students':
                $title = 'Upload/Edit Students';
                $subtitle = 'View/Manage Students';
                break;
            case 'uploadstudents':
                $title = "Upload New Students' Biodata";
                $subtitle = "Upload Students' Biodata";
                break;
            case 'credentials':
                $title = 'Upload Credentials';
                $subtitle = 'Student Initial Credentials';
                break;
            case 'complaints':
                $title = 'Student Complaints';
                $subtitle = $gate->can('complaints.manage') ? 'Treat Complaints' : 'My Complaints';
                break;
            case 'resultslips':
                $title = 'Result Slips';
                $subtitle = $gate->can('results.view_slips') ? 'Current Year' : 'My Result Slip';
                break;
            case 'uploadmarks':
                $title = 'Upload CA/Exam Marks';
                $subtitle = 'End of Semester Marks';
                break;
            case 'restricted':
                $title = 'Restricted Students';
                $subtitle = 'Cannot view Results';
                break;
            case 'acadtermyear':
                $title = 'Global Configurations';
                $subtitle = 'Set Academic Year/Term';
                break;
            case 'editprofile':
                $title = 'Edit Profile';
                $subtitle = 'Profile Management';
                break;
            case 'logs':
                $title = 'System Logs';
                $subtitle = 'Audit Logs';
                break;
            case '':
                $title = 'My Dashboard';
                $subtitle = 'Dashboard';
                break;
            default:
                $title = 'Not Found';
                $subtitle = 'Page Not Found';
                break;
        }

        if ($gate->can('complaints.manage')) {
            $sqlcomplaints = 'SELECT COUNT(*) AS tot FROM tbl_studentcomplaints WHERE status="pending"';
            $resultcom = mysqli_query($link, $sqlcomplaints);
            if ($resultcom) {
                $rcom = mysqli_fetch_object($resultcom);
                $pendingcomplaints = (int) ($rcom->tot ?? 0);
            }
        }

        if ($m === '__invalid__') {
            $contentView = 'view/error-404.php';
            return;
        }

        $role = $gate->role();

        // Unified dashboard home for Student role without needing a separate student.dashboard.php file
        if ($m === '' && $role === 'Student') {
            $renderInlineStudentHome = true;
            return;
        }

        $slug = $m === '' ? 'dashboard' : $m;
        $rolePrefix = match ($role) {
            'Student' => 'student',
            'Teacher' => 'teacher',
            default => 'admin',
        };

        $candidates = [
            __DIR__ . "/view/{$rolePrefix}.{$slug}.php",
            __DIR__ . "/view/admin.{$slug}.php",
            __DIR__ . "/view/{$slug}.php",
        ];

        $contentView = 'view/error-404.php';
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $contentView = ltrim(str_replace(__DIR__, '', $candidate), '/\\');
                break;
            }
        }
    }
);

$showStudentsGroup = $gate->canAny(
    'students.manage',
    'students.credentials',
    'complaints.manage',
    'complaints.create',
    'complaints.view_own',
    'students.view',
    'students.restrict'
);

$showMarksGroup = $gate->canAny(
    'marks.upload',
    'marks.view_all',
    'marks.view_own',
    'results.view_slips',
    'results.view_own'
);

$showSystemGroup = $gate->canAny(
    'system.config',
    'system.logs'
);
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng P.">
    <title>[<?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?>] &bull; <?= htmlspecialchars((string) ($_SESSION['role'] ?? 'Portal'), ENT_QUOTES, 'UTF-8') ?> Panel</title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/buib-logo.png">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,500,600" rel="stylesheet">

    <!-- BEGIN: Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/forms/select/select2.min.css">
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
    <!-- END: Page CSS-->

    <!-- BEGIN: Custom CSS-->
    <link rel="stylesheet" type="text/css" href="assets/css/style.css">
    <!-- END: Custom CSS-->

    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/katex.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/monokai-sublime.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/quill.snow.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/quill.bubble.css">

    <script src="https://cdn.quilljs.com/1.0.5/quill.min.js" type="text/javascript"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>

    <style>
        .hideme {
            display: none;
        }

        .wronganswercomment {
            display: none;
        }

        #mcqblock tr {
            padding-bottom: 10px;
        }

        .table td {
            padding: 2px !important;
        }

        .qtag {
            color: white;
            font-size: 10px;
            float: right;
            background-color: green;
            padding: 3px;
            border-radius: 50%;
        }
    </style>

</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern semi-dark-layout 2-columns navbar-floating footer-static" data-open="click" data-menu="vertical-menu-modern" data-col="2-columns" data-layout="semi-dark-layout">

    <!-- BEGIN: Header-->
    <nav class="header-navbar navbar-expand-lg navbar navbar-with-menu floating-nav navbar-light navbar-shadow" style="background:#ccddaf;">
        <div class="navbar-wrapper">
            <div class="navbar-container content">
                <div class="navbar-collapse" id="navbar-mobile">
                    <div class="mr-auto float-left bookmark-wrapper d-flex align-items-center">
                        <ul class="nav navbar-nav">
                            <li class="nav-item mobile-menu d-xl-none mr-auto"><a class="nav-link nav-menu-main menu-toggle hidden-xs" href="#"><i class="ficon feather icon-menu"></i></a></li>
                        </ul>
                        <div class="col-12 pt-1">
                            <h2 class="content-header-title float-left mb-0"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
                            <div class="breadcrumb-wrapper col-12">
                                <ol class="breadcrumb col-12">
                                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                    <li class="breadcrumb-item active"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    <ul class="nav navbar-nav float-right">
                        <li class="dropdown dropdown-user nav-item">
                            <a class="dropdown-toggle nav-link dropdown-user-link" href="#" data-toggle="dropdown">
                                <div class="user-nav d-sm-flex d-none">
                                    <span class="user-name text-bold-600"><?= htmlspecialchars((string) ($_SESSION['surname'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="user-status"><?= htmlspecialchars((string) ($_SESSION['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <span><img class="round" src="app-assets/images/portrait/small/avatar-s-11.jpg" alt="avatar" height="40" width="40"></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <?php if ($gate->can('profile.edit')): ?>
                                    <a class="dropdown-item" href="dashboard.php?m=editprofile"><i class="feather icon-user"></i> Edit Profile</a>
                                    <div class="dropdown-divider"></div>
                                <?php endif; ?>
                                <a class="dropdown-item" href="controller/action_logout.php"><i class="feather icon-power"></i> Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    <!-- END: Header-->

    <!-- BEGIN: Main Menu-->
    <div class="main-menu menu-fixed menu-dark menu-accordion menu-shadow" data-scroll-to-active="true">
        <div class="navbar-header mb-2">
            <img src="app-assets/omr-logo2.png" style="border-bottom:1px solid #fff; margin-bottom:20px;" /><br />

            <ul class="nav navbar-nav flex-row">
                <li class="nav-item mr-auto">
                    <a class="navbar-brand" href="dashboard.php"></a>
                </li>
                <li class="nav-item nav-toggle">
                    <a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse">
                        <i class="feather icon-x d-block d-xl-none font-medium-4 primary toggle-icon"></i>
                        <i class="toggle-icon feather icon-disc font-medium-4 d-none d-xl-block collapse-toggle-icon primary" data-ticon="icon-disc"></i>
                    </a>
                </li>
            </ul>
        </div>
        <div class="shadow-bottom"></div>
        <div class="main-menu-content">
            <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation">
                <?php if ($gate->can('dashboard.view')): ?>
                    <li class="nav-item">
                        <a href="dashboard.php"><i class="feather icon-home"></i><span class="menu-title" data-i18n="Dashboard">Dashboard</span></a>
                    </li>
                <?php endif; ?>

                <?php if ($showStudentsGroup): ?>
                    <li class="nav-item">
                        <a href="#"><i class="fa fa-child"></i><span class="menu-title" data-i18n="Ecommerce">Students</span></a>
                        <ul class="menu-content">
                            <?php if ($gate->can('students.manage')): ?>
                                <li><a href="dashboard.php?m=uploadstudents"><i class="feather icon-users"></i><span class="menu-item">Upload New Biodata</span></a></li>
                            <?php endif; ?>
                            <?php if ($gate->can('students.credentials')): ?>
                                <li><a href="dashboard.php?m=credentials"><i class="fa fa-lock"></i><span class="menu-item">Upload New Credentials</span></a></li>
                            <?php endif; ?>
                            <?php if ($gate->canAny('complaints.manage', 'complaints.create', 'complaints.view_own')): ?>
                                <li>
                                    <a title="Student complaints" href="dashboard.php?m=complaints">
                                        <i class="feather icon-align-left"></i>
                                        <span class="menu-item">
                                            Complaints<?php if ($gate->can('complaints.manage')): ?> (<?= $pendingcomplaints ?>)<?php endif; ?>
                                        </span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($gate->can('students.view')): ?>
                                <li><a href="dashboard.php?m=students"><i class="fa fa-eye"></i><span class="menu-item">View/Edit</span></a></li>
                            <?php endif; ?>
                            <?php if ($gate->can('students.restrict')): ?>
                                <li><a title="Set students who cannot view results" href="dashboard.php?m=restricted"><i class="fa fa-ban"></i><span class="menu-item">Upload Restricted Students</span></a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($showMarksGroup): ?>
                    <li class="nav-item">
                        <a href="#"><i class="fa fa-percent"></i><span class="menu-title" data-i18n="Ecommerce">Marks</span></a>
                        <ul class="menu-content">
                            <?php if ($gate->can('marks.upload')): ?>
                                <li><a href="dashboard.php?m=uploadmarks"><i class="fa fa-cloud-upload"></i><span class="menu-item">Upload Marks</span></a></li>
                            <?php endif; ?>
                            <?php if ($gate->canAny('results.view_slips', 'results.view_own')): ?>
                                <li><a href="dashboard.php?m=resultslips"><i class="fa fa-file-text-o"></i><span class="menu-item">Result Slips</span></a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if ($showSystemGroup): ?>
                    <li class="nav-item">
                        <a href="#"><i class="feather icon-settings"></i><span class="menu-title" data-i18n="Ecommerce">Setup/Management</span></a>
                        <ul class="menu-content">
                            <?php if ($gate->can('system.config')): ?>
                                <li><a href="dashboard.php?m=acadtermyear"><i class="fa fa-cog"></i><span class="menu-item">Setup Year/Term</span></a></li>
                            <?php endif; ?>
                            <?php if ($gate->can('system.logs')): ?>
                                <li><a href="dashboard.php?m=logs"><i class="fa fa-calendar"></i><span class="menu-item">System Logs</span></a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <!-- END: Main Menu-->

    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-body">
                <?php if (!empty($_GET['emsg'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars((string) $_GET['emsg'], ENT_QUOTES, 'UTF-8') ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php elseif (!empty($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars((string) $_GET['msg'], ENT_QUOTES, 'UTF-8') ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($renderInlineStudentHome): ?>
                    <section class="row justify-content-center">
                        <div class="col-xl-8 col-lg-10 col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">About Product</h4>
                                </div>
                                <div class="card-content">
                                    <div class="card-body text-center">
                                        <p>
                                            Welcome to the <strong>HUIB Online Results Manager (ORM)</strong> portal. This application is intended for BUIB students to view their current semester academic results and official result slips.
                                        </p>
                                        <p class="mb-2">
                                            Only results for the current semester are available online. Please download a PDF copy of your result slip and store it safely in your email or personal storage for future reference.
                                        </p>
                                        <hr />
                                        <p class="mb-1">
                                            Designed by <a href="http://www.fastwebcm.com" target="_blank" rel="noopener">FastWEB Cameroon</a>, Buea &ndash; S.W. Region
                                        </p>
                                        <p class="mb-0 small" style="color: #495057;">
                                            Licensed to: <strong>Hibmat University Institute of Buea</strong>, South West Region, Buea
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php elseif ($contentView !== null): ?>
                    <?php include __DIR__ . '/' . $contentView; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- END: Content-->

    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>

    <!-- BEGIN: Footer-->
    <footer class="footer footer-static footer-light">
        <p class="clearfix blue-grey lighten-2 mb-0">
            <span class="float-md-left d-block d-md-inline-block mt-25">
                COPYRIGHT &copy; <?= date('Y') ?>
                <a class="text-bold-800 grey darken-2" href="https://fastwebcm.com" target="_blank">Designed by FastWEB Cameroon,</a>
                All rights Reserved
            </span>
            <button class="btn btn-primary btn-icon scroll-top" type="button"><i class="feather icon-arrow-up"></i></button>
        </p>
    </footer>
    <!-- END: Footer-->

    <!-- BEGIN: Vendor JS-->
    <script src="app-assets/vendors/js/vendors.min.js"></script>
    <script src="app-assets/vendors/js/editors/quill/quill.min.js"></script>
    <!-- END: Vendor JS-->

    <!-- BEGIN: Theme JS-->
    <script src="app-assets/js/core/app-menu.js"></script>
    <script src="app-assets/js/core/app.js"></script>
    <script src="app-assets/js/scripts/components.js"></script>
    <script src="app-assets/js/scripts/editors/editor-quill.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/pdfmake.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/vfs_fonts.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/datatables.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/datatables.buttons.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/buttons.html5.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/buttons.print.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/buttons.bootstrap.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js"></script>
    <script src="app-assets/js/scripts/datatables/datatable.js"></script>
    <script src="app-assets/vendors/js/forms/select/select2.full.min.js"></script>
    <script src="app-assets/js/scripts/forms/select/form-select2.js"></script>
    <!-- END: Theme JS-->

</body>
<!-- END: Body-->
<?php mysqli_close($link); ?>

</html>
