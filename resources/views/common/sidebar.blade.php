@php
    //dd(Auth::user())
    $users = Auth::user();
    $logo = Session::get('Logo');

@endphp
<!-- SALEXO Dental sidebar styling: presentation only; no route or role logic changes -->
<style>
    .app-menu.navbar-menu {
        --salexo-navy: #203D69;
        --salexo-blue: #609EC2;
        --salexo-hover: #EEF5FA;
        --salexo-active: #E4F0F8;
        --salexo-line: #E6EDF4;
        background: #FFFFFF !important;
        border-right: 1px solid var(--salexo-line) !important;
        box-shadow: 2px 0 16px rgba(32, 61, 105, .035);
    }
    .app-menu .navbar-brand-box {
        background: #FFFFFF !important;
        border-bottom: 1px solid var(--salexo-line);
        box-shadow: none !important;
    }
    .app-menu .navbar-brand-box .logo {
        background: transparent !important;
    }
    .app-menu .navbar-brand-box .logo-lg img {
        max-width: calc(100% - 24px);
        max-height: 76px;
        width: auto !important;
        height: auto !important;
        object-fit: contain;
    }
    .app-menu .navbar-brand-box .logo-sm img {
        max-width: 46px;
        max-height: 46px;
        width: auto;
        height: auto;
        object-fit: contain;
    }
    .app-menu #navbar-nav {
        padding: 12px 10px 20px;
    }
    .app-menu #navbar-nav .menu-title {
        color: #8495A8 !important;
    }
    .app-menu #navbar-nav > .nav-item {
        margin: 2px 0;
    }
    .app-menu #navbar-nav .nav-link.menu-link {
        position: relative;
        border-radius: 9px;
        background: transparent;
        color: #344962 !important;
        font-weight: 500;
        transition: background-color .2s ease, color .2s ease;
    }
    .app-menu #navbar-nav .nav-link.menu-link i,
    .app-menu #navbar-nav .nav-link.menu-link svg {
        color: #66829E !important;
        transition: color .2s ease;
    }
    .app-menu #navbar-nav .nav-link.menu-link:hover,
    .app-menu #navbar-nav .nav-link.menu-link:focus-visible {
        background: var(--salexo-hover) !important;
        color: var(--salexo-navy) !important;
    }
    .app-menu #navbar-nav .nav-link.menu-link:hover i,
    .app-menu #navbar-nav .nav-link.menu-link:focus-visible i {
        color: var(--salexo-navy) !important;
    }
    .app-menu #navbar-nav .nav-link.menu-link.active,
    .app-menu #navbar-nav .nav-link.menu-link[aria-expanded="true"] {
        background: var(--salexo-active) !important;
        color: var(--salexo-navy) !important;
        font-weight: 600;
    }
    .app-menu #navbar-nav .nav-link.menu-link.active::before {
        content: "";
        position: absolute;
        left: 0;
        top: 8px;
        bottom: 8px;
        width: 3px;
        border-radius: 0 4px 4px 0;
        background: var(--salexo-blue);
    }
    .app-menu #navbar-nav .nav-link.menu-link.active i,
    .app-menu #navbar-nav .nav-link.menu-link[aria-expanded="true"] i {
        color: var(--salexo-navy) !important;
    }
    .app-menu #navbar-nav .menu-divider {
        border: 0;
        height: 1px;
        background: var(--salexo-line);
        opacity: 1;
        margin: 6px 10px;
    }
    .app-menu #navbar-nav .menu-dropdown {
        background: transparent !important;
    }
    .app-menu #navbar-nav .menu-dropdown .nav-link {
        border-radius: 7px;
        color: #596F89 !important;
        transition: background-color .2s ease, color .2s ease;
    }
    .app-menu #navbar-nav .menu-dropdown .nav-link:hover,
    .app-menu #navbar-nav .menu-dropdown .nav-link.active {
        background: var(--salexo-hover) !important;
        color: var(--salexo-navy) !important;
    }
    .app-menu #navbar-nav .menu-link[data-bs-toggle="collapse"]::after {
        color: #7591AA !important;
    }
    .app-menu .sidebar-background {
        background: #FFFFFF !important;
        opacity: 1;
    }
    .app-menu #vertical-hover,
    .app-menu #vertical-hover i {
        color: var(--salexo-navy) !important;
    }

    /* FINAL FIX: mini sidebar icon centering.
       Override inherited Velzon/Bootstrap icon margins and pseudo elements.
       Applies only while actually collapsed; full-size sidebar is unchanged. */
    @media (min-width: 768px) {
        html[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link,
        html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link,
        html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link,
        body[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            min-height: 46px !important;
            box-sizing: border-box !important;
        }
        html[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link > i,
        html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link > i,
        html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link > i,
        body[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link > i {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 24px !important;
            height: 24px !important;
            padding: 0 !important;
            margin: 0 !important;
            line-height: 1 !important;
            font-size: 19px !important;
            flex: none !important;
        }
        html[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link > svg,
        html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link > svg,
        html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link > svg,
        body[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link > svg {
            position: absolute !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            margin: 0 !important;
            width: 22px !important;
            height: 22px !important;
        }
        html[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link::after,
        html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link::after,
        html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > .nav-item > a.menu-link::after {
            display: none !important;
        }
        html[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link.active::before,
        body[data-sidebar-size="sm"] .app-menu #navbar-nav > .nav-item > a.menu-link.active::before {
            display: none !important;
        }
    }
    /* Compact SALEXO sidebar – applied only when the header collapses it.
       Preserve all Blade links, authorization, and Bootstrap collapse behavior. */
    @media (min-width: 768px) {
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu.navbar-menu {
            overflow: visible;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu .navbar-brand-box {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 !important;
            height: 70px;
            min-height: 70px;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu .navbar-brand-box .logo-sm {
            display: flex !important;
            justify-content: center;
            align-items: center;
            height: 70px;
            width: 100%;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu .navbar-brand-box .logo-sm img {
            display: block;
            width: 43px !important;
            height: 43px !important;
            max-width: 43px !important;
            max-height: 43px !important;
            object-fit: contain;
            margin: auto;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu .navbar-brand-box .logo-lg {
            display: none !important;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav {
            padding: 12px 7px 20px !important;
            align-items: stretch;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item {
            margin: 3px 0 !important;
            padding: 0 !important;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link {
            box-sizing: border-box;
            display: flex !important;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 46px;
            min-height: 46px;
            padding: 0 !important;
            margin: 0 !important;
            border-radius: 10px;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link > i {
            margin: 0 !important;
            padding: 0 !important;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 24px;
            height: 24px;
            line-height: 1 !important;
            font-size: 19px !important;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link > svg {
            margin: 0 !important;
            width: 21px;
            height: 21px;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .menu-divider,
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .menu-title {
            display: none !important;
        }
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link.active::before {
            top: 10px;
            bottom: 10px;
            left: 0;
            width: 3px;
        }
        /* Keep Bootstrap/Velzon native icon-hover and submenu behavior. */
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link:hover,
        :is([data-sidebar-size="sm"], [data-sidebar-size="sm-hover"], [data-sidebar-size="sm-hover-active"]) .app-menu #navbar-nav > .nav-item > .menu-link:focus-visible {
            background: #EEF5FA !important;
        }
        /* In sm-hover mode the template expands the navigation on hover.
           Restore its usual horizontal layout when the full sidebar is visible. */
        [data-sidebar-size="sm-hover"] .app-menu.navbar-menu:hover #navbar-nav,
        [data-sidebar-size="sm-hover-active"] .app-menu.navbar-menu:hover #navbar-nav {
            padding: 12px 10px 20px !important;
        }
        [data-sidebar-size="sm-hover"] .app-menu.navbar-menu:hover #navbar-nav > .nav-item > .menu-link,
        [data-sidebar-size="sm-hover-active"] .app-menu.navbar-menu:hover #navbar-nav > .nav-item > .menu-link {
            justify-content: flex-start;
            padding: 0.625rem 1.5rem !important;
            height: auto;
            min-height: 44px;
        }
        [data-sidebar-size="sm-hover"] .app-menu.navbar-menu:hover #navbar-nav > .nav-item > .menu-link > i,
        [data-sidebar-size="sm-hover-active"] .app-menu.navbar-menu:hover #navbar-nav > .nav-item > .menu-link > i {
            margin-right: 12px !important;
        }
    }
</style>

<!-- ========== App Menu ========== -->
<div class="app-menu navbar-menu">
    <!-- LOGO -->
    <div class="navbar-brand-box px-0">
        <!-- Dark Logo-->
        <a href="{{ route('home') }}" class="logo logo-dark">

            @if (optional($users)->role_id == 1)
                <span class="logo-sm">
                    <img src="{{ asset('assets/images/logo-new.jpg') }}" alt="" height="50">
                </span>
                <span class="logo-lg">
                    <img src="{{ asset('assets/images/logo-new.jpg') }}" alt="" height="120" width="100%">
                </span>
            @else
                    <!--$logoPath = !empty($logo) ? asset('/upload/logo/' . $logo) : asset('/images/default-logo.png');-->
                @php
                     $logoPath = asset('assets/images/logo-new.jpg');
                     $logoPaths = asset('assets/images/logo-new-sm.jpg');
                @endphp
                <span class="logo-sm">
                    <img src="{{ $logoPaths }}" alt="" height="50">
                </span>
                <span class="logo-lg">
                    <img src="{{ $logoPath }}" alt="" height="90" width="100%">
                </span>
            @endif

        </a>
        <!-- Light Logo-->
        <a href="{{ route('home') }}" class="logo logo-light">
            <span class="logo-sm">
                <img src="{{ asset('assets/images/logo-new.jpg') }}" alt="" height="50">
            </span>
            <span class="logo-lg">
                <img src="{{ asset('assets/images/logo-new.jpg') }}" alt="" height="120" width="100%">
            </span>
        </a>
        <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover"
            id="vertical-hover">
            <i class="ri-record-circle-line"></i>
        </button>
    </div>

    <div id="scrollbar">
        <div class="container-fluid">

            <div id="two-column-menu"></div>
            <ul class="navbar-nav" id="navbar-nav">
                <li class="menu-title"><span data-key="t-menu"></span></li>


                @if (optional(Auth::user())->role_id == 1)
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('home')) {{ 'active' }} @endif"
                            href="{{ route('home') }}">
                            <i class="mdi mdi-speedometer"></i>
                            <span data-key="t-dashboards">Dashboards</span>
                        </a>
                    </li>
                    <hr class="menu-divider">
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('clinic.index')) {{ 'active' }} @endif"
                            href="{{ route('clinic.index') }}">
                            <i class="fas fa-user"></i>
                            <span data-key="t-dashboards">Manage Clinic</span>
                        </a>
                    </li>
                    <hr class="menu-divider">
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('plans.*')) {{ 'active' }} @endif"
                            href="{{ route('plans.index') }}">
                            <i class="fas fa-tags"></i>
                            <span data-key="t-plans">Subscription Plans</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('clinic_subscriptions.index') || request()->routeIs('clinic_subscriptions.show')) {{ 'active' }} @endif"
                            href="{{ route('clinic_subscriptions.index') }}">
                            <i class="fas fa-id-card"></i>
                            <span data-key="t-clinic-subscriptions">Clinic Subscriptions</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('payment_management.*') || request()->routeIs('clinic_subscriptions.payments')) {{ 'active' }} @endif"
                            href="{{ route('payment_management.index') }}">
                            <i class="fas fa-rupee-sign"></i>
                            <span data-key="t-payment-management">Payment Management</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('demo_requests.*')) {{ 'active' }} @endif"
                            href="{{ route('demo_requests.index') }}">
                            <i class="fas fa-desktop"></i>
                            <span data-key="t-demo-requests">Request a Demo</span>
                            @php($newDemoRequests = \App\Models\DemoRequest::where('is_email_verified', 1)->where('status', 'pending')->count())
                            @if ($newDemoRequests)<span class="badge bg-danger ms-1">{{ $newDemoRequests }}</span>@endif
                        </a>
                    </li>
                    <hr class="menu-divider">
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('testimonials.*') || request()->routeIs('blogs.*') || request()->routeIs('legal.*')) {{ 'active' }} @endif"
                            href="#websiteContent" data-bs-toggle="collapse" role="button"
                            aria-expanded="{{ request()->routeIs('testimonials.*') || request()->routeIs('blogs.*') || request()->routeIs('legal.*') ? 'true' : 'false' }}" aria-controls="websiteContent">
                            <i class="fas fa-globe"></i>
                            <span data-key="t-website">Website Content</span>
                        </a>
                        <div class="collapse menu-dropdown {{ request()->routeIs('testimonials.*') || request()->routeIs('blogs.*') || request()->routeIs('legal.*') ? 'show' : '' }}" id="websiteContent">
                            <ul class="nav nav-sm flex-column">
                                <li class="nav-item"><a href="{{ route('testimonials.index') }}" class="nav-link @if (request()->routeIs('testimonials.*')) active @endif">Testimonials</a></li>
                                <li class="nav-item"><a href="{{ route('blogs.index') }}" class="nav-link @if (request()->routeIs('blogs.*')) active @endif">Blogs</a></li>
                                <li class="nav-item"><a href="{{ route('legal.index', 'terms') }}" class="nav-link @if (request()->routeIs('legal.*') && request()->route('type') === 'terms') active @endif">Terms &amp; Conditions</a></li>
                                <li class="nav-item"><a href="{{ route('legal.index', 'privacy') }}" class="nav-link @if (request()->routeIs('legal.*') && request()->route('type') === 'privacy') active @endif">Privacy Policy</a></li>
                                <li class="nav-item"><a href="{{ route('legal.acceptances') }}" class="nav-link @if (request()->routeIs('legal.acceptances') || request()->routeIs('legal.acceptance')) active @endif">Terms Acceptances</a></li>
                                <li class="nav-item"><a href="{{ route('website.home') }}" target="_blank" class="nav-link">Open Website ↗</a></li>
                            </ul>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('settings.*')) {{ 'active' }} @endif"
                            href="{{ route('settings.edit') }}">
                            <i class="fas fa-sliders-h"></i>
                            <span data-key="t-settings">Settings</span>
                        </a>
                    </li>
                @endif



                @if (optional(Auth::user())->role_id == 2 || optional(Auth::user())->role_id == 3)
                    {{-- Subscription status and renewal (always reachable, even when expired) --}}
                    @php($sidebarSubscription = Auth::user()->clinic_id ? app(\App\Services\SubscriptionService::class)->summary((int) Auth::user()->clinic_id) : null)
                    <li class="nav-item">
                        <a class="nav-link menu-link @if (request()->routeIs('subscription.*')) {{ 'active' }} @endif"
                            href="{{ route('subscription.index') }}">
                            <i class="fas fa-id-card"></i>
                            <span data-key="t-my-subscription">My Subscription</span>
                            @if ($sidebarSubscription)
                                <span class="badge {{ $sidebarSubscription['badge'] }} ms-1"
                                    title="{{ $sidebarSubscription['label'] }}">{{ $sidebarSubscription['has_access'] ? $sidebarSubscription['remaining_days'] . 'd' : '!' }}</span>
                            @endif
                        </a>
                    </li>
                    @if (Auth::user()->role_id == 2)
                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('home')) {{ 'active' }} @endif"
                                href="{{ route('home') }}">
                                <i class="mdi mdi-speedometer"></i>
                                <span data-key="t-dashboards">Dashboards</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('users.index')) {{ 'active' }} @endif || @if (request()->routeIs('users.create')) {{ 'active' }} @endif"
                                href="#master" data-bs-toggle="collapse" role="button" aria-expanded="false"
                                aria-controls="master">
                                <i class="fa-solid fa-cogs"></i> <!-- Icon for Master Entry -->
                                <span data-key="t-apps">Master Entry</span>
                            </a>
                            <div class="collapse menu-dropdown" id="master">
                                <ul class="nav nav-sm flex-column">
                                    <li class="nav-item">
                                        <a href="{{ route('treatment.index') }}" class="nav-link"
                                            data-key="t-chat">Treatment
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a href="{{ route('lab.index') }}" class="nav-link" data-key="t-calendar">Lab
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a href="{{ route('dosage.index') }}" class="nav-link"
                                            data-key="t-calendar">Dosage
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a href="{{ route('medicine.index') }}" class="nav-link"
                                            data-key="t-calendar">Medicine
                                        </a>
                                    </li>



                                    <li class="nav-item">
                                        <a href="{{ route('Consentform.index') }}" class="nav-link"
                                            data-key="t-calendar">Consent Form
                                        </a>
                                    </li>

                                    <li class="nav-item">
                                        <a href="{{ route('Caseno.index') }}" class="nav-link"
                                            data-key="t-calendar">Case No
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('user.*')) active @endif"
                                href="{{ route('users.index') }}">
                                <i class="fas fa-user"></i> <!-- User Icon -->
                                <span data-key="t-user">Manage User</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('doctors.index')) {{ 'active' }} @endif"
                                href="{{ route('doctors.index') }}">
                                <i class="fas fa-user-md"></i> <!-- Doctor Icon -->
                                <span data-key="t-doctor">Doctor</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('patient.index')) {{ 'active' }} @endif"
                                href="{{ route('patient.index') }}">
                                <i class="fas fa-user-injured"></i>
                                <span data-key="t-dashboards">Patient</span>
                            </a>
                        </li>
                        
                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('appointment.create')) {{ 'active' }} @endif"
                                href="{{ route('appointment.create') }}">
                                <i class="fas fa-clock"></i>
                                <span data-key="t-dashboards">Appointment</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('vendor.*')) active @endif"
                                href="{{ route('vendor.index') }}">
                                <i class="fas fa-industry"></i> <!-- Vendor Icon -->
                                <span data-key="t-vendor">Vendor</span>
                            </a>
                        </li>
                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('product.*')) active @endif"
                                href="{{ route('product.index') }}">
                                <i class="fas fa-box"></i> <!-- Product Icon -->
                                <span data-key="t-product">Product</span>
                            </a>
                        </li>
                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('product_purchase.*')) active @endif"
                                href="{{ route('product_purchase.index') }}">
                                <i class="fas fa-shopping-cart"></i> <!-- Product Purchase Icon -->
                                <span data-key="t-product-purchase">Product Purchase</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('maintenance.*')) active @endif"
                                href="{{ route('maintenance.index') }}">
                                <i class="fas fa-tools"></i> <!-- Maintenance Icon -->
                                <span data-key="t-maintenance">Maintenance Register</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('Expense.*')) active @endif"
                                href="{{ route('Expense.index') }}">
                                <i class="fas fa-receipt"></i> <!-- Expense Icon -->
                                <span data-key="t-Expense">Expense</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link" href="#reports" data-bs-toggle="collapse" role="button"
                                aria-expanded="false" aria-controls="reports">
                                <i class="fa-solid fa-file-alt"></i> <!-- Icon for Reports -->
                                <span>Report Master</span>
                            </a>
                            <div class="collapse menu-dropdown" id="reports">
                                <ul class="nav nav-sm flex-column">
                                    <li class="nav-item">
                                        <a href="{{ route('payments.report') }}" class="nav-link">Payment Reports</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('patients.report') }}" class="nav-link">Patient Reports</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('reports.due_payments') }}" class="nav-link">Due Payment
                                            Reports</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('reports.pay_to_dr') }}" class="nav-link">Pay To Dr</a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('reports.lab_work_Report') }}" class="nav-link">
                                            Lab Work
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    @endif

                    @if (Auth::user()->role_id == 3)
                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('home')) {{ 'active' }} @endif"
                                href="{{ route('home') }}">
                                <i class="mdi mdi-speedometer"></i>
                                <span data-key="t-dashboards">Dashboards</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('employee.*')) active @endif"
                                href="{{ route('employee.patient_appointment.index') }}">
                                <i class="fas fa-calendar-check"></i> <!-- Appointment Icon -->
                                <span data-key="t-maintenance">Appointments</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('employee.*')) active @endif"
                                href="{{ route('employee.labworks.index') }}">
                                <i class="fas fa-flask"></i> <!-- Labwork Icon -->
                                <span data-key="t-maintenance">Labworks</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('employee.*')) active @endif"
                                href="{{ route('employee.product_purchase.index') }}">
                                <i class="fas fa-shopping-cart"></i> <!-- Product Purchase Icon -->
                                <span data-key="t-product-purchase">Product Purchase</span>
                            </a>
                        </li>

                        <hr class="menu-divider">

                        <li class="nav-item">
                            <a class="nav-link menu-link @if (request()->routeIs('employee.*')) active @endif"
                                href="{{ route('employee.maintenance.index') }}">
                                <i class="fas fa-tools"></i> <!-- Maintenance Icon -->
                                <span data-key="t-maintenance">Maintenance Register</span>
                            </a>
                        </li>
                    @endif

                @endif
            </ul>
        </div>
        <!-- Sidebar -->
    </div>

    <div class="sidebar-background"></div>
</div>
<!-- Left Sidebar End -->
<!-- Vertical Overlay-->
<div class="vertical-overlay"></div>
<style id="salexo-mini-center-final">
/* SALEXO: icon centering only for Velzon's collapsed 70px sidebar.
   Load AFTER app.min.css/custom.css. No expanded-mode changes. */
@media (min-width: 768px) {
  html[data-sidebar-size="sm"] .app-menu.navbar-menu,
  html[data-sidebar-size="sm-hover"] .app-menu.navbar-menu:not(:hover),
  html[data-sidebar-size="sm-hover-active"] .app-menu.navbar-menu:not(:hover) {
    --salexo-mini-width: 70px;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav {
    width: 70px !important;
    padding: 10px 0 20px !important;
    margin: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item {
    width: 70px !important;
    min-width: 70px !important;
    max-width: 70px !important;
    margin: 2px 0 !important;
    padding: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item > a.menu-link,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link {
    position: relative !important;
    display: block !important;
    box-sizing: border-box !important;
    width: 54px !important;
    min-width: 54px !important;
    max-width: 54px !important;
    height: 54px !important;
    min-height: 54px !important;
    margin: 0 auto !important;
    padding: 0 !important;
    border-radius: 10px !important;
    text-align: center !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item > a.menu-link > i,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link > i,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link > i {
    position: absolute !important;
    inset: auto !important;
    top: 50% !important;
    left: 50% !important;
    right: auto !important;
    bottom: auto !important;
    transform: translate(-50%, -50%) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    float: none !important;
    width: 24px !important;
    height: 24px !important;
    line-height: 1 !important;
    font-size: 19px !important;
    margin: 0 !important;
    padding: 0 !important;
    text-align: center !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item > a.menu-link > svg,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link > svg,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link > svg {
    position: absolute !important;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;
    margin: 0 !important;
    width: 22px !important;
    height: 22px !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item > a.menu-link::before,
  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.nav-item > a.menu-link::after,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link::before,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link::after,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link::before,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.nav-item > a.menu-link::after {
    display: none !important;
  }

  html[data-sidebar-size="sm"] .app-menu #navbar-nav > hr.menu-divider,
  html[data-sidebar-size="sm"] .app-menu #navbar-nav > li.menu-title,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > hr.menu-divider,
  html[data-sidebar-size="sm-hover"] .app-menu:not(:hover) #navbar-nav > li.menu-title,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > hr.menu-divider,
  html[data-sidebar-size="sm-hover-active"] .app-menu:not(:hover) #navbar-nav > li.menu-title {
    display: none !important;
  }
}

</style>