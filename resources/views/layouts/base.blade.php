<!DOCTYPE html>
<html data-bs-theme="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Home') | {{ config('app.name') }}</title>

    <meta name="description" content="{{ config('app.name') }}">
    <meta name="robots" content="noindex, nofollow">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ \App\Settings\GeneralSettings::faviconUrl() }}">
    <!--begin::Vendor Stylesheets(used for this page only)-->
    @stack('vendor_styles')
    @yield('datatable_styles')
    <!--end::Vendor Stylesheets-->

    <!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
    <link href="{{ asset('theme/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('theme/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->
    @include('partials.fontawesome')


    <script>
        // Frame-busting to prevent site from being loaded within a frame without permission (click-jacking)
        if (window.top != window.self) { window.top.location.replace(window.self.location.href); }
    </script>
    <!-- Scripts -->
    <script>
        window.Laravel = {!! json_encode(['csrfToken' => csrf_token()]) !!};
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @yield('styles')
</head>

<body id="kt_app_body" data-kt-app-layout="dark-sidebar" data-kt-app-header-fixed="true"
      data-kt-app-sidebar-enabled="true" data-kt-app-sidebar-fixed="true" data-kt-app-sidebar-hoverable="true"
      data-kt-app-sidebar-push-header="true" data-kt-app-sidebar-push-toolbar="true"
      data-kt-app-sidebar-push-footer="true" data-kt-app-toolbar-enabled="true" class="app-default">
<div id="loader"></div>

<!--begin::App-->
<div class="d-flex flex-column flex-root app-root" id="kt_app_root">
    <!--begin::Page-->
    <div class="app-page flex-column flex-column-fluid" id="kt_app_page">
        <!--begin::Header-->
        <x-header />
        <!--end::Header-->

        <!--begin::Wrapper-->
        <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">
            <!--begin::Sidebar-->
            <x-left-nav />
            <!--end::Sidebar-->

            <!--begin::Main-->
            <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                <!--begin::Content wrapper-->
                <div class="d-flex flex-column flex-column-fluid">

                    <!--begin::Toolbar-->
                    {{-- @yield('breadcrumb') --}}
                    @if (isset($breadcrumb))
                        @php
                            $last_item = end($breadcrumb);
                        @endphp
                        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6 {{ request()->routeIs('dashboard') ? 'studio-overview' : '' }}">
                            <!--begin::Toolbar container-->
                            <div id="kt_app_toolbar_container"
                                 class="app-container container-fluid d-flex flex-stack">
                                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                                        {{ $last_item['title'] }}</h1>
                                    @if (count($breadcrumb) > 1)
                                        <nav aria-label="Breadcrumb">
                                            <ol class="breadcrumb erp-breadcrumb-trail fw-semibold fs-7 my-0 pt-1">
                                                <li class="breadcrumb-item text-muted">
                                                    <a href="{{ route('dashboard') }}" class="text-muted text-hover-primary">ERP</a>
                                                </li>
                                                @foreach ($breadcrumb as $bIdx => $bItem)
                                                    @php
                                                        $bItemTitle = preg_replace('/^\d+\s*[—–-]\s*/u', '', (string) ($bItem['title'] ?? ''));
                                                    @endphp
                                                    <li class="breadcrumb-item"><span class="bullet bg-gray-500 w-5px h-2px"></span></li>
                                                    <li class="breadcrumb-item {{ $bIdx === count($breadcrumb) - 1 ? 'text-gray-900' : 'text-muted' }}">
                                                        @if (!empty($bItem['url']) && $bIdx < count($breadcrumb) - 1)
                                                            <a href="{{ $bItem['url'] }}" class="text-muted text-hover-primary">{{ $bItemTitle }}</a>
                                                        @else
                                                            {{ $bItemTitle }}
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        </nav>
                                    @endif
                                </div>

                                <div class="">
                                    @yield('actions')
                                </div>
                            </div>
                            <!--end::Toolbar container-->
                        </div>
                    @endif
                    <!--end::Toolbar-->

                    <!--begin::Content-->
                    <div id="kt_app_content" class="app-content flex-column-fluid">
                        <!--begin::Content container-->
                        <div id="kt_app_content_container" class="app-container container-fluid">
                            @yield('content')
                        </div>
                        <!--end::Content container-->
                    </div>
                    <!--end::Content-->

                </div>
                <!--end::Content wrapper-->

                <!--begin::Footer-->
                <x-footer />
                <!--end::Footer-->
            </div>
            <!--end:::Main-->
        </div>
        <!--end::Wrapper-->
    </div>
    <!--end::Page-->
</div>
<!--end::App-->



<!--begin::Scrolltop-->
<div id="kt_scrolltop" class="scrolltop" data-kt-scrolltop="true">
    <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
</div>
<!--end::Scrolltop-->


<!--begin::Javascript-->
<script>
    var hostUrl = "assets/";
</script>
<!--begin::Global Javascript Bundle(mandatory for all pages)-->
<script src="{{ asset('theme/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset('theme/js/scripts.bundle.js') }}"></script>
<!--end::Global Javascript Bundle-->


<!--begin::Vendors Javascript(used for this page only)-->
{{-- <script src="{{ asset('theme/plugins/custom/fullcalendar/fullcalendar.bundle.js') }}"></script> --}}
{{-- <script src="{{ asset('theme/plugins/custom/formrepeater/formrepeater.bundle.js') }}"></script> --}}
{{-- <script src="{{ asset("theme/plugins/custom/datatables/datatables.bundle.js") }}"></script> --}}

<script type="text/javascript">
    $(document).ready(function() {
        $('.select2').each(function() {
            $(this).removeClass('select2').select2();
        });

        $(".table").on('change', '.form-switch-input', function(e) {
            const target = $(this).data('target');
            $('#loader').show();
            $.ajax({
                method: 'post',
                url: target,
                cache: false,
                data: {
                    'toggle_input' : $(this).prop('checked')
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
            })
                .done(function(res) {
                    $('#loader').hide();
                    location.reload();
                })
        })
    });

    function deleteItemById(item_id) {
        if (confirm('Are you sure want to delete this?')) {
            $(`#${item_id}`).slideUp(300, function() {
                $(this).remove();
            });
        }
        return
    }

    function convert24To12Format(time24) {
        const [sHours, minutes] = time24.match(/([0-9]{1,2}):([0-9]{2})/).slice(1);
        const period = +sHours < 12 ? 'AM' : 'PM';
        const hours = +sHours % 12 || 12;
        return `${hours}:${minutes} ${period}`;
    }

    function confirmDelete(formId = 'deleteForm') {
        if (confirm('Are you sure want to delete?')) {
            $('#' + formId).submit();
        } else {
            return false;
        }
    }

    function confirmDeleteButton() {
        if (confirm('Are you sure want to delete?')) {
            return true
        } else {
            return false;
        }
    }

    function confirmPasswordReset() {
        if (confirm('Are you sure want to reset password?')) {
            return true
        } else {
            return false;
        }
    }

    function confirmDuplicateQuestion() {
        if (confirm('Are you sure want to duplicate this question?')) {
            return true
        } else {
            return false;
        }
    }

    function slugify(str, slug_str = '-', word_length = null) {
        str = str.replace(/^\s+|\s+$/g, ''); // trim leading/trailing white space
        str = str.toLowerCase(); // convert string to lowercase
        str = str.replace(/[^a-z0-9 -]/g, '') // remove any non-alphanumeric characters
            .replace(/\s+/g, slug_str) // replace spaces with hyphens
            .replace(/-+/g, slug_str); // remove consecutive hyphens

        if (word_length) {
            const words = str.split(slug_str);
            str = words.slice(0, word_length).join(slug_str);
        }

        return str;
    }

    function copyToClipboard(text) {
        navigator.clipboard.writeText('${'+text+'}').then(function() {
            alert("Copied to clipboard: " + text);
        }).catch(function(error) {
            alert("Failed to copy: " + error);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        function fmtSize(b) {
            if (!b) return '0 B';
            const k = 1024, s = ['B', 'KB', 'MB', 'GB'], i = Math.floor(Math.log(b) / Math.log(k));
            return (b / Math.pow(k, i)).toFixed(1) + ' ' + s[i];
        }
        document.querySelectorAll('[data-instant-media-widget]').forEach(function (w) {
            const inp = w.querySelector('[data-instant-media-input]'),
                sImg = w.querySelector('[data-media-staged-img]'),
                sVid = w.querySelector('[data-media-staged-video]'),
                ex = w.querySelector('[data-media-existing-preview]'),
                emp = w.querySelector('[data-media-empty-state]'),
                bdg = w.querySelector('[data-media-staged-badge]'),
                meta = w.querySelector('[data-media-file-meta]'),
                can = w.querySelector('[data-media-cancel-replace]'),
                remove = w.querySelector('[data-media-remove-toggle]'),
                defMeta = meta ? meta.textContent.trim() : '';
            if (!inp) return;
            let previewUrl;
            function reset() {
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = null;
                inp.value = '';
                if (sImg) { sImg.src = ''; sImg.classList.add('d-none'); }
                if (sVid) { sVid.src = ''; sVid.classList.add('d-none'); }
                if (ex) ex.classList.remove('d-none');
                if (emp) emp.classList.remove('d-none');
                if (bdg) bdg.classList.add('d-none');
                if (can) can.classList.add('d-none');
                if (meta) meta.textContent = defMeta;
            }
            inp.addEventListener('change', function () {
                const f = inp.files && inp.files[0];
                if (!f) return reset();
                if (remove) remove.checked = false;
                if (previewUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = URL.createObjectURL(f);
                if (ex) ex.classList.add('d-none');
                if (emp) emp.classList.add('d-none');
                if (bdg) bdg.classList.remove('d-none');
                if (can) can.classList.remove('d-none');
                if (f.type.startsWith('video/')) {
                    if (sImg) sImg.classList.add('d-none');
                    if (sVid) { sVid.src = previewUrl; sVid.classList.remove('d-none'); }
                    if (meta) meta.textContent = f.name + ' (' + fmtSize(f.size) + ')';
                } else if (sImg) {
                    if (sVid) sVid.classList.add('d-none');
                    sImg.onload = function () {
                        if (meta) meta.textContent = f.name + ' · ' + fmtSize(f.size) + ' · ' + sImg.naturalWidth + '×' + sImg.naturalHeight + ' px';
                    };
                    sImg.src = previewUrl;
                    sImg.classList.remove('d-none');
                }
            });
            if (can) can.addEventListener('click', reset);
            if (remove) remove.addEventListener('change', function () {
                if (remove.checked) reset();
            });
        });

        document.querySelectorAll('input[type="file"]:not([data-instant-media-input]):not([data-media-file-input])').forEach(function (inp) {
            const box = document.createElement('div');
            box.className = 'mt-2 d-none p-2 border border-primary rounded d-flex align-items-center gap-3';
            box.style.background = 'rgba(16,39,63,.75)';
            box.setAttribute('data-auto-instant-preview', 'true');
            box.innerHTML = '<img data-ap-img class="rounded d-none" style="max-height:68px;max-width:100px;object-fit:contain;background:#071626;padding:2px">'
                + '<video data-ap-vid controls muted playsinline class="rounded d-none" style="max-height:68px;max-width:110px"></video>'
                + '<div class="flex-grow-1"><span class="badge badge-light-primary me-2">Instant Preview</span><span class="text-muted fs-8" data-ap-meta></span></div>'
                + '<button type="button" class="btn btn-xs btn-light-warning py-1 px-2 fs-8" data-ap-cancel>Cancel</button>';
            inp.insertAdjacentElement('afterend', box);
            const img = box.querySelector('[data-ap-img]'), vid = box.querySelector('[data-ap-vid]'), meta = box.querySelector('[data-ap-meta]');
            inp.addEventListener('change', function () {
                const f = inp.files && inp.files[0];
                if (!f) { box.classList.add('d-none'); return; }
                box.classList.remove('d-none');
                const u = URL.createObjectURL(f);
                if (f.type.startsWith('image/')) {
                    vid.classList.add('d-none'); img.src = u; img.classList.remove('d-none');
                    img.onload = function () { meta.textContent = f.name + ' (' + fmtSize(f.size) + ', ' + img.naturalWidth + '×' + img.naturalHeight + 'px)'; };
                } else if (f.type.startsWith('video/')) {
                    img.classList.add('d-none'); vid.src = u; vid.classList.remove('d-none');
                    meta.textContent = f.name + ' (' + fmtSize(f.size) + ')';
                } else {
                    img.classList.add('d-none'); vid.classList.add('d-none');
                    meta.textContent = f.name + ' (' + fmtSize(f.size) + ')';
                }
            });
            box.querySelector('[data-ap-cancel]').addEventListener('click', function () {
                inp.value = ''; img.src = ''; vid.src = ''; box.classList.add('d-none');
            });
        });

        // Duplicate-submission protection on state-changing forms
        document.querySelectorAll('form').forEach(function (form) {
            if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
            form.addEventListener('submit', function (e) {
                if (form.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = 'true';
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
                    btn.classList.add('disabled');
                });
            });
        });
    });

    // function copyToClipboard(text) {
    //     const tempInput = document.createElement('input');
    //     tempInput.value = text;
    //     document.body.appendChild(tempInput);
    //     tempInput.select();
    //
    //     try {
    //         const successful = document.execCommand('copy');
    //         alert(successful ? 'Copied to clipboard ' + text : 'Failed to copy');
    //     } catch (err) {
    //         console.error('Copy error: ', err);
    //     }
    //     document.body.removeChild(tempInput);
    // }

</script>



@stack('vendor_scripts')
@yield('datatable_scripts')
<!--end::Vendors Javascript-->

<!-- LiveWIre Script !-->
<!--begin::Custom Javascript(used for this page only)-->
@stack('scripts')

{{-- <script src="{{ asset("theme/js/widgets.bundle.js") }}"></script> --}}
{{-- <script src="{{ asset("theme/js/custom/widgets.js") }}"></script> --}}
{{-- <script src="{{ asset("theme/js/custom/apps/chat/chat.js") }}"></script> --}}
<!--end::Custom Javascript-->
<!--end::Javascript-->
</body>

</html>
