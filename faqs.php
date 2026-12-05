<?php

require_once __DIR__ . '/bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Frequently Asked Questions | HUIB Results Portal">
    <meta name="keywords" content="">
    <meta name="author" content="Dr. Achankeng Leke P.">
    <title>FAQs | HUIB Results Portal</title>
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
            background-image: linear-gradient(rgba(18, 28, 45, 0.65), rgba(18, 28, 45, 0.72)), url('assets/campus.jpg');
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
        .faq-item-card {
            border: 1px solid #e3e8ee;
            border-radius: 6px !important;
            margin-bottom: 0.75rem;
            overflow: hidden;
        }
        .faq-item-header {
            background-color: #f8fafc;
            cursor: pointer;
            padding: 1rem 1.25rem;
            transition: background-color 0.15s ease;
        }
        .faq-item-header:hover {
            background-color: #eef4ff;
        }
    </style>
</head>
<!-- END: Head-->

<!-- BEGIN: Body-->

<body class="vertical-layout vertical-menu-modern 1-column navbar-floating footer-static blank-page" data-open="click" data-menu="vertical-menu-modern" data-col="1-column">
    <div class="auth-full-bg" aria-hidden="true"></div>

    <!-- BEGIN: Content-->
    <div class="app-content content auth-page-layer">
        <div class="content-wrapper py-2">
            <div class="content-body container">
                <div class="row justify-content-center">
                    <div class="col-xl-9 col-lg-10 col-12">
                        <!-- Top Brand Bar -->
                        <div class="card mb-2 shadow-sm">
                            <div class="card-body py-1 px-2 d-flex flex-wrap justify-content-between align-items-center">
                                <a href="index.php" class="d-flex align-items-center text-decoration-none">
                                    <img src="assets/img/huib-logo.jpeg" alt="HUIb Logo" style="height: 52px;" class="mr-1">
                                    <div>
                                        <h4 class="mb-0" style="color:blue;">HUIB Results <span style="color:black;">Portal</span></h4>
                                        <small style="color: #495057;">Student Help Center &amp; Frequently Asked Questions</small>
                                    </div>
                                </a>
                                <div class="mt-1 mt-sm-0">
                                    <a href="index.php" class="btn btn-outline-primary btn-sm mr-50">
                                        <i class="feather icon-arrow-left mr-25"></i> Sign In
                                    </a>
                                    <a href="signup.php" class="btn btn-primary btn-sm">
                                        <i class="feather icon-user-plus mr-25"></i> Student Sign Up
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Main FAQ Card -->
                        <div class="card shadow-sm">
                            <div class="card-header pb-1">
                                <div class="w-100">
                                    <h2 class="mb-50">Frequently Asked Questions</h2>
                                    <p class="mb-1" style="color: #495057;">
                                        Find quick answers on account activation, viewing semester results, and resolving profile issues.
                                    </p>
                                    <div class="position-relative has-icon-left">
                                        <input type="text"
                                               id="faq-search"
                                               class="form-control"
                                               placeholder="Search questions (e.g., activation email, matricule, missing results, PDF)...">
                                        <div class="form-control-position">
                                            <i class="feather icon-search"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-content">
                                <div class="card-body pt-1">
                                    <div id="accordionWrapa1" role="tablist" aria-multiselectable="true">
                                        <!-- FAQ 1 -->
                                        <div class="card faq-item-card" data-faq-item>
                                            <div id="heading1"
                                                 class="card-header faq-item-header d-flex justify-content-between align-items-center"
                                                 data-toggle="collapse"
                                                 role="button"
                                                 data-target="#accordion1"
                                                 aria-expanded="true"
                                                 aria-controls="accordion1">
                                                <span class="font-weight-bold text-dark">
                                                    1. I can't register because the system does not recognize my email address.
                                                </span>
                                                <i class="feather icon-chevron-down text-primary ml-1"></i>
                                            </div>
                                            <div id="accordion1" role="tabpanel" data-parent="#accordionWrapa1" aria-labelledby="heading1" class="collapse show">
                                                <div class="card-body" style="color: #343a40;">
                                                    <p>
                                                        You must enter the exact email address previously registered on the university's online platform(s). When a mismatch occurs, the system displays a masked hint of the expected email address associated with your matricule number.
                                                    </p>
                                                    <p class="mb-50">
                                                        If you do not recognize or no longer have access to that email, contact support via <a href="mailto:myresult@biakahc.org">myresult@biakahc.org</a> or use the live chat on this page with your matricule number and active email address.
                                                    </p>
                                                    <div class="alert alert-light border mb-0 small" style="color: #343a40;">
                                                        <strong>Tip:</strong> Check the characters in your matricule number carefully—matricules typically use the digit zero (<strong>0</strong>) rather than the capital letter oh (<strong>O</strong>).
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- FAQ 2 -->
                                        <div class="card faq-item-card" data-faq-item>
                                            <div id="heading2"
                                                 class="card-header faq-item-header d-flex justify-content-between align-items-center"
                                                 data-toggle="collapse"
                                                 role="button"
                                                 data-target="#accordion2"
                                                 aria-expanded="false"
                                                 aria-controls="accordion2">
                                                <span class="font-weight-bold text-dark">
                                                    2. I have not received the activation email.
                                                </span>
                                                <i class="feather icon-chevron-down text-primary ml-1"></i>
                                            </div>
                                            <div id="accordion2" role="tabpanel" data-parent="#accordionWrapa1" aria-labelledby="heading2" class="collapse">
                                                <div class="card-body" style="color: #343a40;">
                                                    <p>
                                                        Activation emails usually arrive within <strong>1 to 15 minutes</strong>, though occasionally delivery can take up to 30 minutes. Please check your <strong>Spam / Junk</strong> folder if it does not appear in your inbox.
                                                    </p>
                                                    <p class="mb-0">
                                                        If you no longer have access to your registered email inbox, email <a href="mailto:myresult@biakahc.org">myresult@biakahc.org</a> or message us via live chat with your <strong>matricule number</strong>, <strong>old email</strong>, and <strong>new email</strong>.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- FAQ 3 -->
                                        <div class="card faq-item-card" data-faq-item>
                                            <div id="heading3"
                                                 class="card-header faq-item-header d-flex justify-content-between align-items-center"
                                                 data-toggle="collapse"
                                                 role="button"
                                                 data-target="#accordion3"
                                                 aria-expanded="false"
                                                 aria-controls="accordion3">
                                                <span class="font-weight-bold text-dark">
                                                    3. I cannot find my semester results after logging in.
                                                </span>
                                                <i class="feather icon-chevron-down text-primary ml-1"></i>
                                            </div>
                                            <div id="accordion3" role="tabpanel" data-parent="#accordionWrapa1" aria-labelledby="heading3" class="collapse">
                                                <div class="card-body" style="color: #343a40;">
                                                    <p>
                                                        If no courses or marks appear after you sign in, either your department's results have not yet been published or your account has an administrative/financial hold. Any active restriction reason is displayed directly on your result slip page.
                                                    </p>
                                                    <p class="mb-0">
                                                        Once your clearance is resolved, submit your supporting clearance documents to the system administrator so your access can be restored.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- FAQ 4 -->
                                        <div class="card faq-item-card" data-faq-item>
                                            <div id="heading4"
                                                 class="card-header faq-item-header d-flex justify-content-between align-items-center"
                                                 data-toggle="collapse"
                                                 role="button"
                                                 data-target="#accordion4"
                                                 aria-expanded="false"
                                                 aria-controls="accordion4">
                                                <span class="font-weight-bold text-dark">
                                                    4. Incorrect biodata or missing / wrong marks on my slip.
                                                </span>
                                                <i class="feather icon-chevron-down text-primary ml-1"></i>
                                            </div>
                                            <div id="accordion4" role="tabpanel" data-parent="#accordionWrapa1" aria-labelledby="heading4" class="collapse">
                                                <div class="card-body" style="color: #343a40;">
                                                    <p class="mb-0">
                                                        Sign in to your student dashboard and open the <strong>Complaints</strong> menu to submit a clear, concise report of the biodata error or course mark discrepancy. You can track the resolution status directly from your dashboard.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- FAQ 5 -->
                                        <div class="card faq-item-card mb-0" data-faq-item>
                                            <div id="heading5"
                                                 class="card-header faq-item-header d-flex justify-content-between align-items-center"
                                                 data-toggle="collapse"
                                                 role="button"
                                                 data-target="#accordion5"
                                                 aria-expanded="false"
                                                 aria-controls="accordion5">
                                                <span class="font-weight-bold text-dark">
                                                    5. Can I always access past semester results later on?
                                                </span>
                                                <i class="feather icon-chevron-down text-primary ml-1"></i>
                                            </div>
                                            <div id="accordion5" role="tabpanel" data-parent="#accordionWrapa1" aria-labelledby="heading5" class="collapse">
                                                <div class="card-body" style="color: #343a40;">
                                                    <p class="mb-0">
                                                        No. Always <strong>download and save a PDF copy</strong> of your result slip to your email or personal storage as soon as it is published. Once a new semester's results are released, earlier semester slips are no longer accessible online.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="faq-no-results" class="alert alert-info mt-1 mb-0 d-none">
                                        No matching FAQ found. Try another keyword or contact <a href="mailto:myresult@biakahc.org">myresult@biakahc.org</a>.
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center">
                                <span class="small" style="color: #495057;">
                                    Still need help? Email <a href="mailto:myresult@biakahc.org" class="font-weight-bold">myresult@biakahc.org</a> or use live chat.
                                </span>
                                <a href="index.php" class="small font-weight-bold">Return to Login &rarr;</a>
                            </div>
                        </div>
                    </div>
                </div>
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

    <script>
        (function () {
            var searchInput = document.getElementById('faq-search');
            var items = document.querySelectorAll('[data-faq-item]');
            var emptyBanner = document.getElementById('faq-no-results');
            if (!searchInput || !items.length) return;

            searchInput.addEventListener('input', function () {
                var query = this.value.trim().toLowerCase();
                var visibleCount = 0;

                items.forEach(function (card) {
                    var matches = query === '' || card.textContent.toLowerCase().indexOf(query) !== -1;
                    card.classList.toggle('d-none', !matches);
                    if (matches) visibleCount++;
                });

                if (emptyBanner) {
                    emptyBanner.classList.toggle('d-none', visibleCount > 0);
                }
            });
        })();
    </script>

    <!--Start of Tawk.to Script-->
    <!-- <script type="text/javascript">
    var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
    (function(){
    var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
    s1.async=true;
    s1.src='https://embed.tawk.to/62d56bd47b967b11799a1c3a/1g88qqejf';
    s1.charset='UTF-8';
    s1.setAttribute('crossorigin','*');
    s0.parentNode.insertBefore(s1,s0);
    })();
    </script> -->
    <!--End of Tawk.to Script-->
</body>
<!-- END: Body-->

</html>
