@php use Illuminate\Support\Facades\Auth; @endphp
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="utf-8"/>
    <title>Dashboard | Momaspay Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Momas Admin"/>
    <meta name="author" content="Momaspay"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{url('')}}/public/asset/ass/images/favicon.ico">

    <link href="{{url('')}}/public/asset/ass/css/app.min.css" rel="stylesheet" type="text/css" id="app-style"/>

    <link href="{{url('')}}/public/asset/ass/css/icons.min.css" rel="stylesheet" type="text/css"/>

    <style>
        .search-result {
            border: 1px solid #ccc;
            max-height: 150px;
            overflow-y: auto;
            display: none;
            position: absolute;
            background-color: white;
            width: 100%;
        }

        .search-result div {
            padding: 8px;
            cursor: pointer;
        }

        .search-result div:hover {
            background-color: #f0f0f0;
        }
    </style>

</head>

<!-- body start -->
<body data-menu-color="light" data-sidebar="default">

<!-- Begin page -->
<div id="app-layout">

    <!-- Topbar Start -->
    <div class="topbar-custom">
        <div class="container-fluid">
            <div class="d-flex justify-content-between">
                <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                    <li>
                        <button class="button-toggle-menu nav-link">
                            <i data-feather="menu" class="noti-icon"></i>
                        </button>
                    </li>
                    <li class="d-none d-lg-block">
                        <h5 class="mb-0">Good Morning, Admin</h5>
                    </li>
                </ul>

                <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">

                    <li class="dropdown notification-list topbar-dropdown">
                        <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown"
                           href="analytics.html#" role="button" aria-haspopup="false" aria-expanded="false">
                            <img src="{{url('')}}/public/asset/ass/images/users/user-5.jpg" alt="user-image"
                                 class="rounded-circle">
                            <span class="pro-user-name ms-1">
                                Admin <i class="mdi mdi-chevron-down"></i>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                            <div class="dropdown-header noti-title">
                                <h6 class="text-overflow m-0">Welcome !</h6>
                            </div>
                            <a class='dropdown-item notify-item' href='/logout'>
                                <i class="mdi mdi-location-exit fs-16 align-middle"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </li>

                </ul>
            </div>
        </div>
    </div>
    <!-- end Topbar -->

    <!-- Left Sidebar Start -->
    <div class="app-sidebar-menu">
        <div class="h-100" data-simplebar>

            <!--- Sidemenu -->
            <div id="sidebar-menu">

                <div class="logo-box">
                    <a class='logo logo-light' href='index.html'>
                        <span class="logo-sm">
                            <img src="{{url('')}}/public/asset/ass/images/logo-sm.png" alt="" height="22">
                        </span>
                        <span class="logo-lg">
                            <img src="{{url('')}}/public/asset/ass/images/logo-light.png" alt="" height="24">
                        </span>
                    </a>
                    <a class='logo logo-dark' href='index.html'>
                        <span class="logo-sm">
                            <img src="{{url('')}}/public/asset/ass/images/logo-sm.png" alt="" height="22">
                        </span>
                        <span class="logo-lg">
                            <img src="{{url('')}}/public/asset/ass/images/logo-dark.png" alt="" height="24">
                        </span>
                    </a>
                </div>

                {{-- ===================== ROLE 0: Super Admin ===================== --}}
                @if(Auth::user()->role == 0)
                    <ul id="side-menu">

                        <li class="menu-title">Menu</li>

                        <li>
                            <a class='tp-link' href="/admin/admin-dashboard">
                                <i data-feather="menu"></i>
                                <span> Dashboard </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/estate">
                                <i data-feather="home"></i>
                                <span> Estate </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/beneficiary">
                                <i data-feather="user-plus"></i>
                                <span> Beneficiaries </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/marketer">
                                <i data-feather="briefcase"></i>
                                <span> Marketers </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/transformer-list">
                                <i data-feather="box"></i>
                                <span> Transformer </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/tariff-list">
                                <i data-feather="divide-square"></i>
                                <span> Tariff </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/meter-list">
                                <i data-feather="cpu"></i>
                                <span> Meter </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/customers">
                                <i data-feather="users"></i>
                                <span> Customers </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/estate-service">
                                <i data-feather="layers"></i>
                                <span> Estate Service </span>
                            </a>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarIssuesSuper" data-bs-toggle="collapse">
                                <i data-feather="alert-circle"></i>
                                <span> Issues Management </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarIssuesSuper">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/logged-issues'>All Logged Issues</a></li>
                                    <li><a class='tp-link' href='/admin/resolved-issues'>Resolved Issues</a></li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarAlertsSuper" data-bs-toggle="collapse">
                                <i data-feather="bell"></i>
                                <span> Alerts </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarAlertsSuper">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/new-alert'>Create Alert</a></li>
                                    <li><a class='tp-link' href='/admin/alert-stats'>Alert Statistics</a></li>
                                    <li><a class='tp-link' href='/admin/alerts'>All Alerts</a></li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebar1" data-bs-toggle="collapse">
                                <i data-feather="zap"></i>
                                <span> Meter Token </span>
                                <span class="menu-arrow"></span>
                            </a>

                            <div class="collapse" id="sidebar1">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='/admin/credit-token'>Credit Token</a>
                                    </li>
                                    <li>
                                        <a class='tp-link' href='/admin/retry-token-transactions'>Retry Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebar1">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='/admin/kct-token'>Key Change Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebar1">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='/admin/tamper-token'>Clear Tamper Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebar1">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='/admin/clear-credit-token'>Clear Credit Token</a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/emergency-token">
                                <i data-feather="alert-triangle"></i>
                                <span> Emergency Token </span>
                            </a>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarPostpaid" data-bs-toggle="collapse">
                                <i data-feather="zap"></i>
                                <span> Postpaid Token </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarPostpaid">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='/admin/postpaid-token'>Vend Token</a>
                                    </li>
                                    <li>
                                        <a class='tp-link' href='retry-token-transactions'>Retry Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebarPostpaid">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='kct-token'>Key Change Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebarPostpaid">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='tamper-token'>Clear Tamper Token</a>
                                    </li>
                                </ul>
                            </div>

                            <div class="collapse" id="sidebarPostpaid">
                                <ul class="nav-second-level">
                                    <li>
                                        <a class='tp-link' href='clear-credit-token'>Clear Credit Token</a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/pos-index">
                                <i data-feather="credit-card"></i>
                                <span> POS Merchant </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/access-token">
                                <i data-feather="lock"></i>
                                <span> Access Token </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/users-list">
                                <i data-feather="users"></i>
                                <span> Users </span>
                            </a>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarBaseui" data-bs-toggle="collapse">
                                <i data-feather="package"></i>
                                <span> Reports </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarBaseui">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/report-transaction'>Transactions</a></li>
                                    <li><a class='tp-link' href='/admin/meter-transaction-report'>Meter Transactions</a></li>
                                    <li><a class='tp-link' href='/admin/report-postpaid-tokens'>Postpaid Tokens</a></li>
                                    <li><a class='tp-link' href='/admin/non-vended-customers-report'>Customers Not Vended</a></li>
                                    <li><a class='tp-link' href='/admin/utility-payment'>Utility Payments</a></li>
                                    <li><a class='tp-link' href='/admin/enkpay-payment'>Enkpay Payments</a></li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarBaseui2" data-bs-toggle="collapse">
                                <i data-feather="package"></i>
                                <span> Audits </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarBaseui2">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/tariff_audit'>Tariff</a></li>
                                    <li><a class='tp-link' href='/admin/utility_pay_audit'>Utility Payment</a></li>
                                    <li><a class='tp-link' href='/admin/general_audit'>General</a></li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/settings">
                                <i data-feather="settings"></i>
                                <span> Settings </span>
                            </a>
                        </li>

                    </ul>

                {{-- ===================== ROLE 1 ===================== --}}
                @elseif(Auth::user()->role == 1)

                {{-- ===================== ROLE 2 ===================== --}}
                @elseif(Auth::user()->role == 2)

                {{-- ===================== ROLE 3: Estate Admin (feature-gated) ===================== --}}
                @elseif(Auth::user()->role == 3)
                    <ul id="side-menu">

                        <li class="menu-title">Menu</li>

                        <li>
                            <a class='tp-link' href="/admin/admin-dashboard">
                                <i data-feather="menu"></i>
                                <span> Dashboard </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/transformer-list">
                                <i data-feather="box"></i>
                                <span> Transformer </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/meter-list">
                                <i data-feather="cpu"></i>
                                <span> Meter </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/tariff-list">
                                <i data-feather="divide-square"></i>
                                <span> Tariff </span>
                            </a>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/customers">
                                <i data-feather="users"></i>
                                <span> Customers </span>
                            </a>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarEstateIssues" data-bs-toggle="collapse">
                                <i data-feather="alert-circle"></i>
                                <span> Issues Management </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarEstateIssues">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/logged-issues'>All Logged Issues</a></li>
                                    <li><a class='tp-link' href='/admin/resolved-issues'>Resolved Issues</a></li>
                                </ul>
                            </div>
                        </li>

                        {{-- Estate Service: only shown when status is available (1) --}}
                        @if(($mod_features['services'] ?? 0) == 1)
                            <li>
                                <a class='tp-link' href="/admin/estate-service">
                                    <i data-feather="layers"></i>
                                    <span> Estate Service </span>
                                </a>
                            </li>
                        @endif

                        {{-- Meter Token / Postpaid Token: gated by estate meter vending type --}}
                        @php
                            $ptype = \App\Models\Estate::where('id', Auth::user()->estate_id)->first()->ptype;
                            $vending_type = \App\Models\Estate::where('id', Auth::user()->estate_id)->first()->estate_meter_vending_type ?? 1;
                        @endphp

                        @if($vending_type == 1)
                            <li>
                                <a href="charts-mixed.html#sidebar1" data-bs-toggle="collapse">
                                    <i data-feather="zap"></i>
                                    <span> Meter Token </span>
                                    <span class="menu-arrow"></span>
                                </a>

                                @if($ptype == 2 || $ptype == 3)
                                    <div class="collapse" id="sidebar1">
                                        <ul class="nav-second-level">
                                            <li><a class='tp-link' href='/admin/credit-token'>Credit Token</a></li>
                                        </ul>
                                    </div>

                                    <div class="collapse" id="sidebar1">
                                        <ul class="nav-second-level">
                                            <li><a class='tp-link' href='/admin/kct-token'>Key Change Token</a></li>
                                        </ul>
                                    </div>

                                    <div class="collapse" id="sidebar1">
                                        <ul class="nav-second-level">
                                            <li><a class='tp-link' href='/admin/tamper-token'>Clear Tamper Token</a></li>
                                        </ul>
                                    </div>

                                    <div class="collapse" id="sidebar1">
                                        <ul class="nav-second-level">
                                            <li><a class='tp-link' href='/admin/clear-credit-token'>Clear Credit Token</a></li>
                                        </ul>
                                    </div>
                                @endif
                            </li>
                        @endif

                        @if($vending_type == 0 && ($ptype == 2 || $ptype == 3))
                            <li>
                                <a href="charts-mixed.html#sidebarPostpaid" data-bs-toggle="collapse">
                                    <i data-feather="zap"></i>
                                    <span> Postpaid Token </span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse" id="sidebarPostpaid">
                                    <ul class="nav-second-level">
                                        <li><a class='tp-link' href='/admin/postpaid-token'>Vend Token</a></li>
                                        <li><a class='tp-link' href='retry-token-transactions'>Retry Token</a></li>
                                    </ul>
                                </div>

                                <div class="collapse" id="sidebarPostpaid">
                                    <ul class="nav-second-level">
                                        <li><a class='tp-link' href='kct-token'>Key Change Token</a></li>
                                    </ul>
                                </div>

                                <div class="collapse" id="sidebarPostpaid">
                                    <ul class="nav-second-level">
                                        <li><a class='tp-link' href='tamper-token'>Clear Tamper Token</a></li>
                                    </ul>
                                </div>

                                <div class="collapse" id="sidebarPostpaid">
                                    <ul class="nav-second-level">
                                        <li><a class='tp-link' href='clear-credit-token'>Clear Credit Token</a></li>
                                    </ul>
                                </div>
                            </li>
                        @endif

                        {{-- Access Token: only shown when status is available (1) --}}
                        @if(($mod_features['access_token'] ?? 0) == 1)
                            <li>
                                <a class='tp-link' href="/admin/access-token">
                                    <i data-feather="lock"></i>
                                    <span> Access Token </span>
                                </a>
                            </li>
                        @endif

                        <li>
                            <a class='tp-link' href="/admin/users-list">
                                <i data-feather="users"></i>
                                <span> Users </span>
                            </a>
                        </li>

                        <li>
                            <a href="charts-mixed.html#sidebarBaseui" data-bs-toggle="collapse">
                                <i data-feather="package"></i>
                                <span> Reports </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="sidebarBaseui">
                                <ul class="nav-second-level">
                                    <li><a class='tp-link' href='/admin/report-transaction'>Transactions</a></li>
                                    <li><a class='tp-link' href='/admin/meter-transaction-report'>Meter Transactions</a></li>
                                    <li><a class='tp-link' href='/admin/report-postpaid-tokens'>Postpaid Tokens</a></li>
                                    <li><a class='tp-link' href='/admin/non-vended-customers-report'>Customers Not Vended</a></li>
                                </ul>
                            </div>
                        </li>

                        <li>
                            <a class='tp-link' href="/admin/settings">
                                <i data-feather="settings"></i>
                                <span> Settings </span>
                            </a>
                        </li>

                    </ul>

                {{-- ===================== ROLE 4: Estate Staff ===================== --}}
                @elseif(Auth::user()->role == 4)
                    <ul id="side-menu">

                        <li class="menu-title">Menu</li>

                        <li>
                            <a class='tp-link' href="/admin/access-token">
                                <i data-feather="lock"></i>
                                <span> Access Token </span>
                            </a>
                        </li>

                    </ul>

                {{-- ===================== ROLE 5 ===================== --}}
                @elseif(Auth::user()->role == 5)

                @else
                @endif

            </div>
            <!-- End Sidebar -->

            <div class="clearfix"></div>

        </div>
    </div>
    <!-- Left Sidebar End -->

    <!-- ============================================================== -->
    <!-- Start Page Content here -->
    <!-- ============================================================== -->

    <div class="content-page">

        @yield('content')

        <!-- Footer Start -->
        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col fs-13 text-muted text-center">
                        &copy;
                        <script>document.write(new Date().getFullYear())</script>
                        - MOMASPAY
                    </div>
                </div>
            </div>
        </footer>
        <!-- end Footer -->

    </div>

    <script>
        let sessionLifetime = {{ config('session.lifetime') }} * 60 * 1000;
        let warningTime = sessionLifetime - (5 * 60 * 1000);

        setTimeout(function () {
            alert('Your session is about to expire. Please save your work!');
        }, warningTime);

        setTimeout(function () {
            window.location.href = '/login';
        }, sessionLifetime);

        // Prevent browser back button from showing cached authenticated pages after logout
        window.addEventListener('pageshow', function (event) {
            var perfEntries = (window.performance && window.performance.getEntriesByType) ? window.performance.getEntriesByType('navigation') : null;
            var isBackForward = (perfEntries && perfEntries.length > 0 && perfEntries[0].type === 'back_forward') ||
                                (window.performance && window.performance.navigation && window.performance.navigation.type === 2);
            if (event.persisted || isBackForward) {
                window.location.reload();
            }
        });
    </script>

</div>
<!-- END wrapper -->

<!-- Vendor -->
<script src="{{url('')}}/public/asset/ass/libs/jquery/jquery.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/simplebar/simplebar.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/node-waves/waves.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/waypoints/lib/jquery.waypoints.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/jquery.counterup/jquery.counterup.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/feather-icons/feather.min.js"></script>

<!-- Datatables js -->
<script src="{{url('')}}/public/asset/ass/libs/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons/js/buttons.colVis.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons/js/buttons.flash.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons/js/buttons.html5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons/js/buttons.print.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-keytable/js/dataTables.keyTable.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-keytable-bs5/js/keyTable.bootstrap5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-select/js/dataTables.select.min.js"></script>
<script src="{{url('')}}/public/asset/ass/libs/datatables.net-select-bs5/js/select.bootstrap5.min.js"></script>
<script src="{{url('')}}/public/asset/ass/js/pages/datatable.init.js"></script>
<script src="{{url('')}}/public/asset/ass/js/app.js"></script>

</body>
</html>
