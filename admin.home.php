<?php

require_once __DIR__ . '/bootstrap.php';
include_once __DIR__ . '/config/rcs_config.php'; // provides db connection $link

use App\Auth\AuthManager;
use App\Middleware\AuthMiddleware;
use App\Middleware\MiddlewareRunner;
use App\Middleware\RoleMiddleware;

$auth = new AuthManager($link);

(new MiddlewareRunner())->run(
    [
        new AuthMiddleware($auth, 'index.php'),
        new RoleMiddleware($auth, ['Admin'], 'index.php'),
    ],
    static function () use ($link, &$m, &$title, &$subtitle, &$pendingcomplaints): void {
        $m = (string) ($_GET['m'] ?? '');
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
                $subtitle = 'Treat Complaints';
                break;
            case 'resultslips':
                $title = 'Result Slips';
                $subtitle = 'Current Year';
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
                $subtitle = 'Admin Profile Management';
                break;
            case 'logs':
                $title = 'System Logs';
                $subtitle = 'Audit Logs';
                break;
            case '':
            default:
                $title = 'My Dashboard';
                $subtitle = 'Dashboard';
                break;
        }

        $pendingcomplaints = 0;
        $sqlcomplaints = 'SELECT COUNT(*) AS tot FROM tbl_studentcomplaints WHERE status="pending"';
        $resultcom = mysqli_query($link, $sqlcomplaints);
        if ($resultcom) {
            $rcom = mysqli_fetch_object($resultcom);
            $pendingcomplaints = (int) ($rcom->tot ?? 0);
        }
    }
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
    <title>[<?= $subtitle ?>] &bull;Admin Panel</title>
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
    </style>

</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern semi-dark-layout 2-columns  navbar-floating footer-static  " data-open="click" data-menu="vertical-menu-modern" data-col="2-columns" data-layout="semi-dark-layout">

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
                            <h2 class="content-header-title float-left mb-0"><?= $title ?></h2>
                            <div class="breadcrumb-wrapper col-12">
                                <ol class="breadcrumb col-12">
                                    <li class="breadcrumb-item"><a href="index.php">Home</a>
                                    </li>

                                    <li class="breadcrumb-item active"><?= @$subtitle ?><a href="#"></a>
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </div>
                    <ul class="nav navbar-nav float-right">

                        <!-- <li class="nav-item d-none d-lg-block"><a class="nav-link nav-link-expand"><i class="ficon feather icon-maximize"></i></a></li>
                        <li class="nav-item nav-search"><a class="nav-link nav-link-search"><i class="ficon feather icon-search"></i></a>
                            <div class="search-input">
                                <div class="search-input-icon"><i class="feather icon-search primary"></i></div>
                                <input class="input" type="text" placeholder="Search keyword..." tabindex="-1" data-search="template-list">
                                <div class="search-input-close"><i class="feather icon-x"></i></div>
                                <ul class="search-list search-list-main"></ul>
                            </div>
                        </li> -->

                        <li class="dropdown dropdown-user nav-item"><a class="dropdown-toggle nav-link dropdown-user-link" href="#" data-toggle="dropdown">
                                <div class="user-nav d-sm-flex d-none"><span class="user-name text-bold-600"><?= @$_SESSION['surname'] ?></span><span class="user-status"><?= @$_SESSION['role'] ?></span></div><span><img class="round" src="app-assets/images/portrait/small/avatar-s-11.jpg" alt="avatar" height="40" width="40"></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right"><a class="dropdown-item" href="admin.home.php?m=editprofile"><i class="feather icon-user"></i> Edit Profile</a>
                                <div class="dropdown-divider"></div><a class="dropdown-item" href="controller/action_logout.php"><i class="feather icon-power"></i> Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    <ul class="main-search-list-defaultlist d-none">


        <li class="auto-suggestion d-flex align-items-center cursor-pointer"><a class="d-flex align-items-center justify-content-between py-50 w-100" href="#">
                <div class="d-flex align-items-center">
                    <div class="avatar mr-50"><img src="app-assets/images/portrait/small/avatar-s-8.jpg" alt="png" height="32"></div>
                    <div class="search-data">
                        <p class="search-data-title mb-0"><?= @$_SESSION['surname'] ?></p><small class="text-muted"><?= @$_SESSION['role'] ?></small>
                    </div>
                </div>
            </a></li>

    </ul>
    <ul class="main-search-list-defaultlist-other-list d-none">
        <li class="auto-suggestion d-flex align-items-center justify-content-between cursor-pointer"><a class="d-flex align-items-center justify-content-between w-100 py-50">
                <div class="d-flex justify-content-start"><span class="mr-75 feather icon-alert-circle"></span><span>No results found.</span></div>
            </a></li>
    </ul>
    <!-- END: Header-->


    <!-- BEGIN: Main Menu-->
    <div class="main-menu menu-fixed menu-dark menu-accordion menu-shadow" data-scroll-to-active="true">
        <div class="navbar-header mb-2">
            <img src="../app-assets/omr-logo2.png" style="border-bottom:1px solid #fff; margin-bottom:20px;" /><Br />

            <ul class="nav navbar-nav flex-row">
                <li class="nav-item mr-auto"><a class="navbar-brand" href="admin.home.php">
                        <!-- <div class="brand-logo"></div> -->
                        <!-- <h2 class="brand-text mb-0">AcadPack Ultra</h2> -->
                    </a></li>
                <li class="nav-item nav-toggle"><a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse"><i class="feather icon-x d-block d-xl-none font-medium-4 primary toggle-icon"></i><i class="toggle-icon feather icon-disc font-medium-4 d-none d-xl-block collapse-toggle-icon primary" data-ticon="icon-disc"></i></a></li>
            </ul>
        </div>
        <div class="shadow-bottom"></div>
        <div class="main-menu-content">
            <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation">
                <li class=" nav-item"><a href="?m=dashboard"><i class="feather icon-home"></i><span class="menu-title" data-i18n="Dashboard">Dashboard</span></a>

                </li>


                <li class=" nav-item"><a href="#"><i class="fa fa-child"></i><span class="menu-title" data-i18n="Ecommerce">Students</span></a>
                    <ul class="menu-content">
                        <li><a href="?m=uploadstudents"><i class="feather icon-users"></i><span class="menu-item" data-i18n="Details">Upload New Biodata</span></a>
                        </li>

                        <li><a href="?m=credentials"><i class="fa fa-lock"></i><span class="menu-item" data-i18n="Details">Upload New Credentials</span></a>
                        </li>

                        <li><a title="Treat students complaints" href="?m=complaints"><i class="feather icon-align-left"></i><span class="menu-item" data-i18n="Shop">Complaints (<?= @$pendingcomplaints ?>)</span></a>
                        </li>


                        <li><a href="?m=students"><i class="fa fa-eye"></i><span class="menu-item" data-i18n="Details">View/Edit</span></a>

                        </li>
                        <li><a title="Set students who cannot view results" href="?m=restricted"><i class="fa fa-ban"></i><span class="menu-item" data-i18n="Details">Upload Restricted Students</span></a>
                        </li>

                    </ul>
                </li>


                <li class=" nav-item"><a href="#"><i class="fa fa-percent"></i><span class="menu-title" data-i18n="Ecommerce">Marks</span></a>
                    <ul class="menu-content">
                        <li><a href="?m=uploadmarks"><i class="fa fa-cloud-upload"></i><span class="menu-item" data-i18n="Shop">Upload Marks</span></a>
                        </li>
                        <li><a href="?m=resultslips"><i class="fa fa-file-text-o"></i><span class="menu-item" data-i18n="Details">Result Slips</span></a>
                        </li>

                    </ul>
                </li>


                <li class=" nav-item"><a href="#"><i class="feather icon-settings"></i><span class="menu-title" data-i18n="Ecommerce">Setup/Management </span></a>
                    <ul class="menu-content">

                        <!-- <li><a href="?m=teachers"><i class="feather icon-user"></i><span class="menu-item" data-i18n="Shop">Teachers/Users</span></a>
                        </li> -->

                        <li><a href="?m=acadtermyear"><i class="fa fa-cog"></i><span class="menu-item" data-i18n="Shop">Setup Year/Term</span></a>
                        </li>

                        <li><a href="?m=logs"><i class="fa fa-calendar"></i><span class="menu-item" data-i18n="Shop">System Logs</span></a>
                        </li>


                    </ul>
                </li>




            </ul>
        </div>
    </div>
    <!-- END: Main Menu-->

    <style>
        .qtag {
            color: white;
            font-size: 10px;
            float: right;
            background-color: green;
            padding: 3px;
            border-radius: 50%;
        }
    </style>

    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">

            <div class="content-body">

                <!-- Basic Vertical form layout section start -->
                <!-- content loads here -->
                <?php
                $m = @$_GET['m'];
if (empty($m)) {
    include('view/admin.dashboard.php');
} else {
    if (file_exists('view/admin.' . $m . '.php')) {
        include('view/admin.' . $m . '.php');
    } else { //bad link
        include('view/error-404.php');
    }
}
?>

                <!-- end of content loads here -->
            </div>
        </div>
    </div>
    <!-- END: Content-->

    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>

    <!-- BEGIN: Footer-->
    <footer class="footer footer-static footer-light">
        <p class="clearfix blue-grey lighten-2 mb-0"><span class="float-md-left d-block d-md-inline-block mt-25">COPYRIGHT &copy; <?= date('Y') ?><a class="text-bold-800 grey darken-2" href="https://fastwebcm.com" target="_blank">Designed by FastWEB Cameroon,</a>All rights Reserved</span>
            <button class="btn btn-primary btn-icon scroll-top" type="button"><i class="feather icon-arrow-up"></i></button>
        </p>
    </footer>
    <!-- END: Footer-->


    <!-- BEGIN: Vendor JS-->
    <script src="app-assets/vendors/js/vendors.min.js"></script>

    <script src="app-assets/vendors/js/editors/quill/quill.min.js"></script>
    <!-- BEGIN Vendor JS-->

    <!-- BEGIN: Page Vendor JS-->
    <!-- END: Page Vendor JS-->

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

    <!-- BEGIN: Page JS-->
    <script src="app-assets/js/scripts/datatables/datatable.js"></script>
    <!-- END: Page JS-->

    <!-- END: Theme JS-->

    <!-- BEGIN: Page JS-->
    <!-- END: Page JS-->
    <!-- BEGIN: Page Vendor JS-->
    <script src="app-assets/vendors/js/forms/select/select2.full.min.js"></script>
    <!-- END: Page Vendor JS-->

    <!-- BEGIN: Page JS-->
    <script src="app-assets/js/scripts/forms/select/form-select2.js"></script>
    <!-- END: Page JS-->

</body>
<!-- END: Body-->
<?php mysqli_close($link); ?>

</html>
