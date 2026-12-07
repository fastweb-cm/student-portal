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
if ($m === '' || $m === 'dashboard') {
    $m = 'profile';
}
if (!preg_match('/^[a-z0-9_-]+$/', $m)) {
    $m = '__invalid__';
}

$routePermissions = [
    'profile'        => 'profile.edit',
    'students'       => 'students.view',
    'uploadstudents' => 'students.manage',
    'credentials'    => 'students.credentials',
    'complaint'      => ['complaints.view_own', 'complaints.create'],
    'complaints'     => 'complaints.manage',
    'resultslips'    => ['results.view_slips', 'results.view_own'],
    'uploadmarks'    => 'marks.upload',
    'restricted'     => 'students.restrict',
    'acadtermyear'   => 'system.config',
    'logs'           => 'system.logs',
    'passtokens'     => 'system.config',
    'resultreleases' => 'results.publish',
];

$requiredPermissions = $routePermissions[$m] ?? 'profile.edit';

$title = 'Edit Profile';
$subtitle = 'Profile Management';
$pendingcomplaints = 0;
$contentView = null;
$renderInlineStudentHome = false;

(new MiddlewareRunner())->run(
    [
        new AuthMiddleware($auth, 'index.php'),
        new PermissionMiddleware($auth, $requiredPermissions, 'dashboard.php?m=profile'),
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
            case 'complaint':
                $title = 'My Complaints';
                $subtitle = 'Submit & Track Complaints';
                break;
            case 'complaints':
                $title = 'Student Complaints';
                $subtitle = 'Treat Complaints';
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
            case 'profile':
                $title = 'Edit Profile';
                $subtitle = 'Profile Management';
                break;
            case 'logs':
                $title = 'System Logs';
                $subtitle = 'Audit Logs';
                break;
            case 'passtokens':
                $title = 'Signup Pass Tokens';
                $subtitle = 'Generate & Print Batch Passes';
                break;
            case 'resultreleases':
                $title = 'Result Releases';
                $subtitle = 'Publish / Gate Student Results';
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
        $slug = $m;
        $rolePrefix = match ($role) {
            'Student' => 'student',
            'Teacher' => 'teacher',
            default => 'admin',
        };

        $candidates = match (true) {
            $slug === 'resultslips' && $role === 'Student' => [
                __DIR__ . '/view/student.resultslip.php',
                __DIR__ . '/view/student.resultslips.php',
                __DIR__ . '/view/admin.resultslips.php',
                __DIR__ . '/view/resultslips.php',
            ],
            $slug === 'resultslips' => [
                __DIR__ . '/view/admin.resultslips.php',
                __DIR__ . "/view/{$rolePrefix}.resultslips.php",
                __DIR__ . '/view/resultslips.php',
            ],
            $slug === 'complaints' && $role === 'Student' => [
                __DIR__ . '/view/student.complaint.php',
                __DIR__ . '/view/error-404.php',
            ],
            $slug === 'complaints' => [
                __DIR__ . '/view/admin.complaints.php',
                __DIR__ . "/view/{$rolePrefix}.complaints.php",
                __DIR__ . '/view/complaints.php',
            ],
            $slug === 'resultreleases' => [
                __DIR__ . '/view/admin.resultreleases.php',
                __DIR__ . "/view/{$rolePrefix}.resultreleases.php",
                __DIR__ . '/view/resultreleases.php',
            ],
            default => [
                __DIR__ . "/view/{$rolePrefix}.{$slug}.php",
                __DIR__ . "/view/admin.{$slug}.php",
                __DIR__ . "/view/{$slug}.php",
            ],
        };

        $contentView = 'view/error-404.php';
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $contentView = ltrim(str_replace(__DIR__, '', $candidate), '/\\');
                break;
            }
        }
    }
);

// ---------------------------------------------------------------------------
// View helpers
// ---------------------------------------------------------------------------
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$routeUrl = static fn (string $route): string => $route === ''
    ? 'dashboard.php?m=profile'
    : 'dashboard.php?m=' . rawurlencode($route);

$displayName = trim((string) ($_SESSION['surname'] ?? '')) ?: 'User';
$displayRole = trim((string) ($_SESSION['role'] ?? ''));
$nameParts = preg_split('/\s+/', $displayName) ?: [$displayName];
$initials = strtoupper(
    substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : substr($nameParts[0], 1, 1))
);

// ---------------------------------------------------------------------------
// Sidebar menu: Dashboard item removed; Profile is default
// ---------------------------------------------------------------------------
$menu = [
    ['type' => 'header', 'label' => 'Academics'],
    ['type' => 'item', 'route' => 'resultslips', 'label' => 'Result Slips', 'icon' => 'feather icon-file-text', 'can' => ['results.view_slips', 'results.view_own']],
    ['type' => 'item', 'route' => 'resultreleases', 'label' => 'Result Releases', 'icon' => 'feather icon-check-square', 'can' => ['results.publish']],
    ['type' => 'item', 'route' => 'uploadmarks', 'label' => 'Upload Marks', 'icon' => 'feather icon-upload-cloud', 'can' => ['marks.upload']],

    ['type' => 'header', 'label' => 'Student Management'],
    [
        'type' => 'group',
        'label' => 'Students',
        'icon' => 'feather icon-users',
        'children' => [
            ['route' => 'students', 'label' => 'View / Edit', 'can' => ['students.view']],
            ['route' => 'uploadstudents', 'label' => 'Upload Biodata', 'can' => ['students.manage']],
            // ['route' => 'credentials', 'label' => 'Upload Credentials', 'can' => ['students.credentials']],
            ['route' => 'restricted', 'label' => 'Restricted Students', 'can' => ['students.restrict']],
        ],
    ],

    ['type' => 'header', 'label' => 'Support'],
    $gate->can('complaints.manage')
        ? [
            'type' => 'item',
            'route' => 'complaints',
            'label' => 'Complaints',
            'icon' => 'feather icon-message-square',
            'can' => ['complaints.manage'],
            'badge' => $pendingcomplaints,
        ]
        : [
            'type' => 'item',
            'route' => 'complaint',
            'label' => 'My Complaints',
            'icon' => 'feather icon-message-square',
            'can' => ['complaints.create', 'complaints.view_own'],
        ],

    ['type' => 'header', 'label' => 'System'],
    ['type' => 'item', 'route' => 'acadtermyear', 'label' => 'Academic Year / Term', 'icon' => 'feather icon-calendar', 'can' => ['system.config']],
    ['type' => 'item', 'route' => 'logs', 'label' => 'System Logs', 'icon' => 'feather icon-activity', 'can' => ['system.logs']],
    [
        'type' => 'item',
        'route' => 'passtokens',
        'label' => 'Pass Tokens',
        'icon' => 'feather icon-lock',
        'can' => ['system.config'],
    ],

    ['type' => 'header', 'label' => 'Account'],
    ['type' => 'item', 'route' => 'profile', 'label' => 'My Profile', 'icon' => 'feather icon-user', 'can' => ['profile.edit']],
    ['type' => 'item', 'href' => 'controller/action_logout.php', 'label' => 'Logout', 'icon' => 'feather icon-power'],
];

$isAllowed = static fn (array $item): bool => empty($item['can']) || $gate->canAny(...$item['can']);

$visibleMenu = [];
$pendingHeader = null; // headers are only shown if at least one item under them is visible
foreach ($menu as $item) {
    if ($item['type'] === 'header') {
        $pendingHeader = $item;
        continue;
    }

    if ($item['type'] === 'group') {
        $item['children'] = array_values(array_filter($item['children'], $isAllowed));
        if ($item['children'] === []) {
            continue;
        }
        $item['active'] = in_array($m, array_column($item['children'], 'route'), true);
    } else {
        if (!$isAllowed($item)) {
            continue;
        }
        $item['active'] = isset($item['route']) && $item['route'] === $m;
    }

    if ($pendingHeader !== null) {
        $visibleMenu[] = $pendingHeader;
        $pendingHeader = null;
    }
    $visibleMenu[] = $item;
}
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <meta name="author" content="Dr. Achankeng P.">
    <title><?= $e($subtitle) ?> &bull; <?= $e($displayRole ?: 'Portal') ?> Portal</title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/img/huib-logo.jpeg">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,500,600" rel="stylesheet">

    <!-- BEGIN: Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/forms/select/select2.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/katex.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/monokai-sublime.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/quill.snow.css">
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/editors/quill/quill.bubble.css">
    <!-- END: Vendor CSS-->

    <!-- BEGIN: Theme CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/css/bootstrap.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/bootstrap-extended.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/colors.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/components.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/dark-layout.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/semi-dark-layout.css">
    <!-- END: Theme CSS-->

    <!-- BEGIN: Page CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/css/core/menu/menu-types/vertical-menu.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/core/colors/palette-gradient.css">
    <!-- END: Page CSS-->

    <!-- BEGIN: Custom CSS-->
    <link rel="stylesheet" type="text/css" href="assets/css/style.css">
    <link rel="stylesheet" type="text/css" href="assets/css/portal.css">
    <!-- END: Custom CSS-->

    <!-- Loaded in <head> because some views run inline scripts before the footer scripts -->
    <script src="https://cdn.quilljs.com/1.0.5/quill.min.js" type="text/javascript"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern semi-dark-layout 2-columns navbar-floating footer-static" data-open="click" data-menu="vertical-menu-modern" data-col="2-columns" data-layout="semi-dark-layout">

    <!-- BEGIN: Header-->
    <nav class="header-navbar navbar-expand-lg navbar navbar-with-menu floating-nav navbar-light navbar-shadow">
        <div class="navbar-wrapper">
            <div class="navbar-container content">
                <div class="navbar-collapse" id="navbar-mobile">
                    <div class="mr-auto float-left bookmark-wrapper d-flex align-items-center">
                        <ul class="nav navbar-nav">
                            <li class="nav-item mobile-menu d-xl-none mr-auto">
                                <a class="nav-link nav-menu-main menu-toggle hidden-xs" href="#" aria-label="Open menu"><i class="ficon feather icon-menu"></i></a>
                            </li>
                        </ul>
                        <span class="navbar-page-title d-none d-md-inline-block"><?= $e($displayRole ?: 'Portal') ?> Portal</span>
                    </div>

<?php $sessionPhoto = trim((string) ($_SESSION['photo'] ?? '')); ?>
<ul class="nav navbar-nav float-right">
    <li class="dropdown dropdown-user nav-item">
        <a class="dropdown-toggle nav-link dropdown-user-link" href="#" data-toggle="dropdown" aria-label="Account menu">
            <div class="user-nav d-sm-flex d-none">
                <span class="user-name text-bold-600"><?= $e($displayName) ?></span>
                <span class="user-status"><?= $e($displayRole) ?></span>
            </div>
            <?php if ($sessionPhoto !== ''): ?>
                <div class="avatar m-0">
                    <img src="<?= $e($sessionPhoto) ?>"
                         alt="<?= $e($displayName) ?>"
                         style="width:40px;height:40px;object-fit:cover;">
                </div>
            <?php else: ?>
                <div class="avatar bg-primary m-0">
                    <div class="avatar-content"><?= $e($initials) ?></div>
                </div>
            <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            <!-- name/role are hidden next to the avatar on phones, so show them here -->
            <div class="dropdown-header d-sm-none">
                <div class="text-bold-600"><?= $e($displayName) ?></div>
                <small class="text-muted"><?= $e($displayRole) ?></small>
            </div>
            <div class="dropdown-divider d-sm-none"></div>
            <?php if ($gate->can('profile.edit')): ?>
                <a class="dropdown-item" href="<?= $e($routeUrl('profile')) ?>"><i class="feather icon-user"></i> My Profile</a>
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
        <div class="navbar-header">
            <ul class="nav navbar-nav flex-row">
                <li class="nav-item mr-auto">
                    <a class="navbar-brand" href="dashboard.php">
                        <img class="portal-logo" src="assets/img/huib-logo.jpeg" alt="Logo">
                        <h2 class="brand-text mb-0">Results Portal</h2>
                    </a>
                </li>
                <li class="nav-item nav-toggle">
                    <a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse" aria-label="Toggle menu">
                        <i class="feather icon-x d-block d-xl-none font-medium-4 primary toggle-icon"></i>
                        <i class="toggle-icon feather icon-disc font-medium-4 d-none d-xl-block collapse-toggle-icon primary" data-ticon="icon-disc"></i>
                    </a>
                </li>
            </ul>
        </div>
        <div class="shadow-bottom"></div>
        <div class="main-menu-content">
            <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation">
                <?php foreach ($visibleMenu as $item): ?>
                    <?php if ($item['type'] === 'header'): ?>
                        <li class="navigation-header"><span><?= $e($item['label']) ?></span></li>
                    <?php elseif ($item['type'] === 'group'): ?>
                        <li class="nav-item has-sub<?= $item['active'] ? ' open sidebar-group-active' : '' ?>">
                            <a href="#"><i class="<?= $e($item['icon']) ?>"></i><span class="menu-title"><?= $e($item['label']) ?></span></a>
                            <ul class="menu-content">
                                <?php foreach ($item['children'] as $child): ?>
                                    <li<?= $child['route'] === $m ? ' class="active"' : '' ?>>
                                        <a href="<?= $e($routeUrl($child['route'])) ?>"><i class="feather icon-circle"></i><span class="menu-item"><?= $e($child['label']) ?></span></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item<?= $item['active'] ? ' active' : '' ?>">
                            <a href="<?= $e($item['href'] ?? $routeUrl($item['route'])) ?>">
                                <i class="<?= $e($item['icon']) ?>"></i><span class="menu-title"><?= $e($item['label']) ?></span>
                                <?php if (!empty($item['badge'])): ?>
                                    <span class="badge badge-pill badge-danger float-right mr-2"><?= (int) $item['badge'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <!-- END: Main Menu-->

    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <!-- <div class="content-header row">
                <div class="content-header-left col-12 mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                            <h2 class="content-header-title float-left mb-0<?= $m === '' ? ' border-0' : '' ?>"><?= $e($title) ?></h2>
                            <?php if ($m !== ''): ?>
                                <div class="breadcrumb-wrapper col-12">
                                    <ol class="breadcrumb">
                                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                                        <li class="breadcrumb-item active"><?= $e($subtitle) ?></li>
                                    </ol>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div> -->

            <div class="content-body">
                <?php if (!empty($_GET['emsg'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $e($_GET['emsg']) ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php elseif (!empty($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $e($_GET['msg']) ?>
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
                                            Welcome to the <strong>HUIB Online Results Manager (ORM)</strong> portal. This application is intended for HUIb students to view their current semester academic results and official result slips.
                                        </p>
                                        <p class="mb-2">
                                            Only results for the current semester are available online. Please download a PDF copy of your result slip and store it safely in your email or personal storage for future reference.
                                        </p>
                                        <hr />
                                        <p class="mb-1">
                                            Designed by <a href="http://www.fastwebcm.com" target="_blank" rel="noopener">FastWEB Cameroon</a>, Buea &ndash; S.W. Region
                                        </p>
                                        <p class="mb-0 small text-muted">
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
    <p class="blue-grey lighten-2 mb-0 d-flex justify-content-center align-items-center position-relative">
        <span class="mt-25 text-center">
            &copy; <?= date('Y') ?>
            <a class="text-bold-800 grey darken-2" href="https://fastwebcm.org" target="_blank" rel="noopener">FastWEB Cameroon</a>. All rights reserved.
        </span>
        <button class="btn btn-primary btn-icon scroll-top" type="button" aria-label="Back to top"><i class="feather icon-arrow-up"></i></button>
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

    <script src="assets/js/auth-password-controls.js"></script>

</body>
<!-- END: Body-->
<?php mysqli_close($link); ?>

</html>
