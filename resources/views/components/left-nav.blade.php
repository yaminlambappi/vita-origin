<div id="kt_app_sidebar" class="app-sidebar flex-column" data-kt-drawer="true" data-kt-drawer-name="app-sidebar"
    data-kt-drawer-activate="{default: true, lg: false}" data-kt-drawer-overlay="true" data-kt-drawer-width="min(280px, 86vw)"
    data-kt-drawer-direction="start" data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">
    <!--begin::Logo-->
    <div class="app-sidebar-logo px-6" id="kt_app_sidebar_logo">
        <!--begin::Logo image-->
        @php
            $sidebarLogo = \App\Settings\GeneralSettings::faviconUrl();
        @endphp
        <a href="{{ route('dashboard') }}" class="app-sidebar-brand text-decoration-none">
            <span class="app-sidebar-logo-default">
                <img alt="{{ config('app.name') }}" src="{{ $sidebarLogo }}" class="h-35px app-sidebar-brand-img" />
                <span class="text-white fw-bold fs-4">{{ config('app.name') }}</span>
            </span>
            <img alt="{{ config('app.name') }}" src="{{ $sidebarLogo }}" class="h-30px app-sidebar-logo-minimize app-sidebar-brand-img" />
        </a>
        <!--end::Logo image-->
        <!--begin::Sidebar toggle-->
        <button type="button" aria-label="Toggle compact navigation" id="kt_app_sidebar_toggle"
            class="app-sidebar-toggle btn btn-icon btn-shadow btn-sm btn-color-muted btn-active-color-primary h-30px w-30px position-absolute top-50 start-100 translate-middle rotate"
            data-kt-toggle="true" data-kt-toggle-state="active" data-kt-toggle-target="body"
            data-kt-toggle-name="app-sidebar-minimize">
            <i class="fa-solid fa-chevron-left fs-3 rotate-180" aria-hidden="true"></i>
        </button>
        <!--end::Sidebar toggle-->
    </div>
    <!--end::Logo-->

    <!--begin::sidebar menu-->
    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <!--begin::Menu wrapper-->
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper">
            <!--begin::Scroll wrapper-->
            <div id="kt_app_sidebar_menu_scroll" class="scroll-y my-5 mx-3" data-kt-scroll="true"
                data-kt-scroll-activate="true" data-kt-scroll-height="auto"
                data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
                data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px"
                data-kt-scroll-save-state="true">
                <!--begin::Menu-->
                <nav aria-label="Administration" class="menu menu-column menu-rounded menu-sub-indention fw-semibold fs-6" id="kt_app_sidebar_menu"
                    data-kt-menu="true" data-kt-menu-expand="false">

                    @php
                        $rawRouteName = request()->route()?->getName();
                        $routeAliases = [
                            'erp.orders.show' => 'erp.orders.index',
                            'erp.orders.create' => 'erp.orders.index',
                            'erp.products.edit' => 'erp.products.index',
                            'services.create' => 'services.index',
                            'services.edit' => 'services.index',
                            'pages.create' => 'pages.index',
                            'pages.edit' => 'pages.index',
                            'faqs.create' => 'faqs.index',
                            'faqs.edit' => 'faqs.index',
                            'purchase-orders.create' => 'purchase-orders.index',
                            'purchase-orders.show' => 'purchase-orders.index',
                            'lots.show' => 'lots.index',
                            'users.create' => 'users.index',
                            'users.edit' => 'users.index',
                            'user-roles.config' => 'user-roles.index',
                        ];
                        $routeName = $routeAliases[$rawRouteName] ?? $rawRouteName;
                        $currentGroup = $menus->first(fn ($menu) => $routeName && ($menu->route_name === $routeName || $menu->sub_menus->contains('route_name', $routeName)));
                        $mainSlug = $currentGroup ? Str::slug($currentGroup->title, '_') : Str::slug($mm ?? '', '_');
                        $currentChild = $currentGroup?->sub_menus->firstWhere('route_name', $routeName);
                        $subSlug = $currentGroup ? Str::slug($currentChild?->title ?? '', '_') : Str::slug($sm ?? '', '_');
                        session(['mm' => $mainSlug, 'sm' => $subSlug]);
                    @endphp
                    @foreach ($menus as $menu)
                        @php
                            $mm_title_slug = Str::slug($menu->title, '_');
                            $menu_url = $menu->route_name && Route::has($menu->route_name) ? route($menu->route_name) : ($menu->menu_url ? url($menu->menu_url) : '#');
                            $mm_url = $menu_url . ($menu_url !== '#' ? '?mm=' . $mm_title_slug : '');
                            $selected = $mainSlug === $mm_title_slug;
                        @endphp
                        <!--begin:Menu item-->
                        <div class="menu-item
                            {{ $selected ? 'here show' : '' }}
                            {{ $menu->sub_menus->count() ? 'menu-accordion' : '' }}"
                            data-kt-menu-trigger="{{ $menu->sub_menus->count() ? 'click' : '' }}">
                            <!--begin:Menu link-->
                            @if ($menu->sub_menus->count() == 0)
                                <a class="menu-link" aria-label="{{ $menu->title }}" @if ($selected) aria-current="page" @endif href="{{ $mm_url }}">
                                    <span class="menu-icon">
                                        <i class="{{ \App\Support\FontAwesome::menu($menu->menu_icon ?? 'element-11') }} fs-2" aria-hidden="true"></i>
                                    </span>
                                    <span class="menu-title">{{ $menu->title }}</span>
                                </a>
                            @else
                                <button type="button" aria-label="{{ $menu->title }}" aria-expanded="{{ $selected ? 'true' : 'false' }}" aria-controls="nav-children-{{ $menu->id }}" class="menu-link">
                                    <span class="menu-icon">
                                        <i class="{{ \App\Support\FontAwesome::menu($menu->menu_icon ?? 'element-11') }} fs-2" aria-hidden="true"></i>
                                    </span>
                                    <span class="menu-title">{{ $menu->title }}</span>
                                    <span class="menu-arrow"></span>
                                </button>

                                <!--begin:Menu sub-->
                                <div id="nav-children-{{ $menu->id }}" class="menu-sub menu-sub-accordion">
                                    @foreach ($menu->sub_menus as $child_menu)
                                    @php
                                        $sm_title_slug = Str::slug($child_menu->title, '_');
                                        $title_slug = "mm={$mm_title_slug}&sm={$sm_title_slug}";
                                        $sm_url = $child_menu->route_name && Route::has($child_menu->route_name) ? route($child_menu->route_name) : ($child_menu->menu_url ? url($child_menu->menu_url) : '#');
                                        $sm_url .= $sm_url != '#' ? "?{$title_slug}" : '';
                                    @endphp
                                    <!--begin:Menu item-->
                                    <div class="menu-item">
                                        <!--begin:Menu link-->
                                        <a class="menu-link {{ $selected && $subSlug === $sm_title_slug ? 'active' : '' }}"
                                            @if ($selected && $subSlug === $sm_title_slug) aria-current="page" @endif href="{{ $sm_url }}">
                                            <span class="menu-bullet">
                                                <span class="bullet bullet-dot"></span>
                                            </span>
                                            <span class="menu-title">{{ $child_menu->title }}</span>
                                        </a>
                                        <!--end:Menu link-->
                                    </div>
                                    <!--end:Menu item-->
                                    @endforeach
                                </div>
                                <!--end:Menu sub-->
                            @endif
                            <!--end:Menu link-->

                        </div>
                        <!--end:Menu item-->
                    @endforeach
                </nav>
                <!--end::Menu-->
            </div>
            <!--end::Scroll wrapper-->
        </div>
        <!--end::Menu wrapper-->
    </div>
    <!--end::sidebar menu-->

    @if (app()->environment('local') && auth()->user()->is_superuser)
        <div class="app-sidebar-footer flex-column-auto pt-2 pb-6 px-6" id="kt_app_sidebar_footer">
            <a href="{{ route('component-preview') }}" class="btn btn-primary overflow-hidden text-nowrap w-100">
                <span class="btn-label">Beverage preview</span>
            </a>
        </div>
    @endif
</div>

@push('scripts')
<script>
    // Metronic manages accordion clicks and can close a sibling when a group opens.
    document.querySelectorAll('#kt_app_sidebar_menu .menu-accordion').forEach((group) => {
        const trigger = group.querySelector('button[aria-expanded]');
        if (!trigger) return;
        new MutationObserver(() => {
            trigger.setAttribute('aria-expanded', String(group.classList.contains('show')));
        }).observe(group, {attributes: true, attributeFilter: ['class']});
    });
</script>
@endpush
