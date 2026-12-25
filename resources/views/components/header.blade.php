<div id="kt_app_header" class="app-header" data-kt-sticky="true" data-kt-sticky-activate="{default: true, lg: true}"
    data-kt-sticky-name="app-header-minimize" data-kt-sticky-offset="{default: '200px', lg: '0'}"
    data-kt-sticky-animation="false">
    <!--begin::Header container-->
    <div class="app-container container-fluid d-flex align-items-stretch justify-content-between"
        id="kt_app_header_container">
        <!--begin::Sidebar mobile toggle-->
        <div class="d-flex align-items-center d-lg-none ms-n3 me-1 me-md-2" title="Show sidebar menu">
            <button type="button" aria-label="Open navigation" aria-controls="kt_app_sidebar" class="btn btn-icon btn-active-color-primary w-35px h-35px" id="kt_app_sidebar_mobile_toggle">
                <i class="fa-solid fa-bars fs-2 fs-md-1" aria-hidden="true"></i>
            </button>
        </div>
        <!--end::Sidebar mobile toggle-->
        <!--begin::Mobile logo-->
        <div class="d-flex align-items-center flex-grow-1 flex-lg-grow-0">
            <a href="{{ route('dashboard') }}" class="d-lg-none">
                <img alt="Logo" src="{{ \App\Settings\GeneralSettings::faviconUrl() }}" class="h-30px" />
            </a>
        </div>
        <!--end::Mobile logo-->

        <!--begin::Header wrapper-->
        <div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1" id="kt_app_header_wrapper">

            <!--begin::Menu wrapper-->
            <div class="app-header-menu app-header-mobile-drawer align-items-stretch" data-kt-drawer="true"
                data-kt-drawer-name="app-header-menu" data-kt-drawer-activate="{default: true, lg: false}"
                data-kt-drawer-overlay="true" data-kt-drawer-width="250px" data-kt-drawer-direction="end"
                data-kt-drawer-toggle="#kt_app_header_menu_toggle" data-kt-swapper="true"
                data-kt-swapper-mode="{default: 'append', lg: 'prepend'}"
                data-kt-swapper-parent="{default: '#kt_app_body', lg: '#kt_app_header_wrapper'}">
                <!--begin::Menu-->
                <div class="menu menu-rounded menu-column menu-lg-row my-5 my-lg-0 align-items-center fw-semibold px-2 px-lg-0 gap-3"
                    id="kt_app_header_menu" data-kt-menu="true">
                    @if (Route::has('erp.search'))
                        <form action="{{ route('erp.search') }}" method="GET" class="d-none d-md-flex align-items-center position-relative" role="search">
                            <i class="fa-solid fa-magnifying-glass position-absolute ms-3 text-muted fs-7"></i>
                            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm ps-9 pe-3"
                                   style="min-width: 240px; background: #0b1e32; border-color: #25435c;"
                                   placeholder="Search orders, SKUs, lots, POs…" aria-label="Global ERP search">
                        </form>
                    @endif

                    @if (auth()->user()->is_superuser)
                    <div class="menu-item here show menu-here-bg menu-lg-down-accordion me-0 me-lg-2">
                        <span class="menu-link py-1 px-3">
                            <span class="menu-title fs-7">Role: Super Admin</span>
                        </span>
                    </div>
                    @elseif (session('role'))
                    <div class="menu-item here show menu-here-bg menu-lg-down-accordion me-0 me-lg-2">
                        <span class="menu-link py-1 px-3">
                            <span class="menu-title fs-7">Role: {{ session('role')->title }}</span>
                        </span>
                    </div>
                    @endif

                    <a href="{{ route('storefront.home') }}" target="_blank" class="btn btn-sm btn-light-info py-1 px-3 d-none d-xl-inline-flex align-items-center">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Live Website
                    </a>
                </div>
                <!--end::Menu-->
            </div>
            <!--end::Menu wrapper-->

            <!--begin::Navbar-->
            <div class="app-navbar flex-shrink-0 d-flex align-items-center gap-2">
                @if (Route::has('erp.orders.index'))
                    <div class="app-navbar-item">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-primary dropdown-toggle py-1 px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-plus me-1"></i> Quick Create
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow" style="min-width:220px;background:#10273f;border:1px solid #25435c">
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('erp.orders.create') }}"><i class="fa-solid fa-cart-plus me-2 text-primary"></i> New Sales Order</a></li>
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('erp.products.create') }}"><i class="fa-solid fa-bottle-water me-2 text-info"></i> Add Product</a></li>
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('purchase-orders.create') }}"><i class="fa-solid fa-file-invoice me-2 text-warning"></i> New Purchase Order</a></li>
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('erp.production-orders.index') }}"><i class="fa-solid fa-industry me-2 text-success"></i> New Production Order</a></li>
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('erp.stock.in') }}"><i class="fa-solid fa-arrow-down-to-line me-2 text-primary"></i> Stock In</a></li>
                                <li><a class="dropdown-item text-gray-800 py-2" href="{{ route('erp.expenses.index') }}"><i class="fa-solid fa-receipt me-2 text-danger"></i> Log Expense</a></li>
                            </ul>
                        </div>
                    </div>
                @endif
                @if (Route::has('erp.notification-settings.edit'))
                    <div class="app-navbar-item">
                        <a href="{{ route('erp.notification-settings.edit') }}" class="btn btn-icon btn-sm btn-light position-relative" aria-label="Notifications" title="Notifications & Alerts">
                            <i class="fa-solid fa-bell fs-5"></i>
                        </a>
                    </div>
                @endif

                <!--begin::User menu-->
                <div class="app-navbar-item ms-1 ms-md-4" id="kt_header_user_menu_toggle">
                    <!--begin::Menu wrapper-->
                    <button type="button" aria-label="Account menu" class="cursor-pointer symbol symbol-35px border-0 p-0 bg-transparent"
                        data-kt-menu-trigger="{default: 'click'}" data-kt-menu-attach="parent"
                        data-kt-menu-placement="bottom-end">
                        <img src="{{ auth()->user()->photo_url }}" class="rounded-3" alt="user" style="border: 1px solid #c1cada; " />
                    </button>
                    <!--begin::User account menu-->
                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px"
                        data-kt-menu="true">
                        <!--begin::Menu item-->
                        <div class="menu-item px-3">
                            <div class="menu-content d-flex align-items-center px-3">
                                <!--begin::Avatar-->
                                <div class="symbol symbol-50px me-5">
                                    <img alt="Logo" src="{{ auth()->user()->photo_url }}" />
                                </div>
                                <!--end::Avatar-->
                                <!--begin::Username-->
                                <div class="d-flex flex-column">
                                    <div class="fw-bold d-flex align-items-center fs-5">{{ auth()->user()->name }}</div>
                                    <a href="#" class="fw-semibold text-muted text-hover-primary fs-7">{{ auth()->user()->userid }}</a>
                                </div>
                                <!--end::Username-->
                            </div>
                        </div>
                        @if(auth()->user()->is_superuser)
                        <div class="separator my-2"></div>
                        <div class="menu-item px-5">
                            <a href="{{ route('system-info') }}" class="menu-link px-5">System Info</a>
                        </div>
                        @endif
                        <div class="separator my-2"></div>
                        <div class="menu-item px-5">
                            <a href="{{ route('users.show',['user' => auth()->user()->id]) }}" class="menu-link px-5">My Profile</a>
                        </div>
                        <div class="separator my-2"></div>
                        <!--begin::Menu item-->
                        <div class="menu-item px-5">
                            <a href="#"
                                onclick="event.preventDefault(); document.getElementById('logoutForm').submit()"
                                class="menu-link px-5">
                                Sign Out

                                <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                                    @csrf
                                </form>
                            </a>
                        </div>
                        <!--end::Menu item-->
                    </div>
                    <!--end::User account menu-->
                    <!--end::Menu wrapper-->
                </div>
                <!--end::User menu-->
                <!--begin::Aside toggle-->
                <!--end::Header menu toggle-->
            </div>
            <!--end::Navbar-->
        </div>
        <!--end::Header wrapper-->
    </div>
    <!--end::Header container-->



</div>
