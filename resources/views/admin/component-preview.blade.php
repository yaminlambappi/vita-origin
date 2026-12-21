@extends('layouts.admin')
@section('title', 'Component Preview — Design System')
@section('content')
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                    Component Preview
                </h1>
                <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                    <li class="breadcrumb-item text-muted">Admin Console</li>
                    <li class="breadcrumb-item"><span class="bullet bg-gray-400 w-5px h-2px"></span></li>
                    <li class="breadcrumb-item text-muted">Design System</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-fluid">
            <div class="alert alert-info d-flex align-items-center p-5 mb-10">
                <i class="ki-duotone ki-shield-tick fs-2hx text-info me-4">
                    <span class="path1"></span><span class="path2"></span>
                </i>
                <div class="d-flex flex-column">
                    <h4 class="mb-1 text-dark">Phase 0.4 Component Preview</h4>
                    <span>Private preview of storefront design system components with synthetic examples (AGENTS §23 step 0.4). Access restricted to authenticated admin users.</span>
                </div>
            </div>

            {{-- Product symbols (beverage 3D illustrations) --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Product Symbols — Beverage Illustration Registry</h3>
                    <div class="card-toolbar">
                        <span class="badge badge-light-primary">§2.6.2 required set</span>
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-5">Isometric beverage line art, 48×48 viewBox, 1.2px stroke, lime offset shadow on decorative use. Component: <code>&lt;x-storefront.product-symbol category="water" /&gt;</code></p>
                    <div class="row g-5">
                        @foreach(['water' => 'Packaged Water', 'electrolyte' => 'Electrolyte Drink', 'juice' => 'Fruit Juice', 'droplet' => 'Droplet (quality icon)', 'crate' => 'Crate (distribution)', 'pallet' => 'Pallet (warehouse)', 'tank' => 'Tank (production)', 'flask' => 'Flask (quality lab)', 'truck' => 'Truck (delivery)'] as $category => $label)
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="border border-gray-300 rounded p-5 text-center">
                                    <div class="mb-3" style="color: #c9ee19; width: 48px; height: 48px; margin: 0 auto;">
                                        <x-storefront.product-symbol :category="$category" class="w-100 h-100" />
                                    </div>
                                    <div class="fw-semibold text-gray-800 fs-7">{{ $label }}</div>
                                    <div class="text-muted fs-8">{{ $category }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Color tokens --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Color Palette</h3>
                    <div class="card-toolbar">
                        <span class="badge badge-light-info">Preserved baseline + lime accent</span>
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-5">Dark ink background, bone/off-white text, lime accent (§2.6.2). See <code>tailwind.config.js</code> and <code>resources/css/storefront.css</code>.</p>
                    <div class="row g-5">
                        @foreach([
                            ['Ink', '#19191d', 'Dark background, primary text'],
                            ['Cream', '#e4e8da', 'Light text on dark backgrounds'],
                            ['Lime (accent)', '#c9ee19', 'Primary accent, CTAs, highlights'],
                            ['Canvas', '#f8f8f4', 'Light background'],
                            ['Line', '#d8d8d0', 'Borders, dividers'],
                            ['Muted', '#626169', 'Muted text, placeholders'],
                        ] as [$name, $hex, $usage])
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="w-40px h-40px rounded me-3 border border-gray-300" style="background-color: {{ $hex }};"></div>
                                    <div>
                                        <div class="fw-semibold text-gray-800">{{ $name }}</div>
                                        <div class="text-muted fs-8">{{ $hex }}</div>
                                    </div>
                                </div>
                                <div class="text-muted fs-8">{{ $usage }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Typography --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Typography Scale</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-5">Inter (sans), Archivo Black (display bold), Instrument Serif (editorial emphasis).</p>
                    <div class="mb-5">
                        <div class="fw-bold fs-5 text-gray-800 mb-2">Display Heading (Inter)</div>
                        <div class="text-dark" style="font-family: Inter, sans-serif; font-size: clamp(2rem, 4vw, 3.5rem); line-height: 1.1; letter-spacing: -0.035em;">Premium beverage manufacturing</div>
                    </div>
                    <div class="mb-5">
                        <div class="fw-bold fs-5 text-gray-800 mb-2">Body (Inter, 1rem, line-height 1.5)</div>
                        <div style="font-family: Inter, sans-serif; font-size: 1rem; line-height: 1.5; max-width: 68ch;">
                            Vita-Origin produces packaged drinking water, electrolyte drinks, and fruit juice. This is DEMO copy demonstrating readable body text flow with no health, purity, certification or sourcing claims (AGENTS §2.6.1, §0.5).
                        </div>
                    </div>
                    <div class="mb-5">
                        <div class="fw-bold fs-5 text-gray-800 mb-2">Small Label (0.72rem, uppercase, 0.1em spacing)</div>
                        <div style="font-family: Inter, sans-serif; font-size: 0.72rem; line-height: 1.4; letter-spacing: 0.1em; text-transform: uppercase; font-weight: 500; color: #626169;">Product category</div>
                    </div>
                </div>
            </div>

            {{-- Responsive grid --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Responsive Grid (§20.1)</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-row-bordered align-middle gs-5">
                            <thead>
                                <tr class="fw-bold text-muted bg-light">
                                    <th>Breakpoint</th>
                                    <th>Columns</th>
                                    <th>Gutter</th>
                                    <th>Max Width</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge badge-light-primary">≥1200px</span></td>
                                    <td>12</td>
                                    <td>24px</td>
                                    <td>1440px content, 1600px container</td>
                                    <td>Desktop</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-light-info">768–1199px</span></td>
                                    <td>8</td>
                                    <td>20px</td>
                                    <td>—</td>
                                    <td>Tablet</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-light-success">320–767px</span></td>
                                    <td>4</td>
                                    <td>16px outer</td>
                                    <td>—</td>
                                    <td>Mobile, single reading order</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-secondary mt-5">
                        <strong>ERP layout:</strong> 240px collapsible nav, 64px top bar, fluid workspace. Touch targets 44×44px min, scan controls 48px (§20.1).
                    </div>
                </div>
            </div>

            {{-- Motion & accessibility --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Motion & Accessibility</h3>
                </div>
                <div class="card-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <h5 class="text-gray-800 mb-3">Timing (§20.3)</h5>
                            <ul class="text-muted">
                                <li>Hover/focus feedback: <strong>160ms</strong></li>
                                <li>State transitions (tabs, filters): <strong>320ms</strong></li>
                                <li>Form validation: <strong>250ms</strong></li>
                                <li>Easing: <code>cubic-bezier(0.22,1,0.36,1)</code></li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-gray-800 mb-3">Reduced Motion</h5>
                            <ul class="text-muted">
                                <li>All animations → <strong>0.01ms</strong>, single iteration</li>
                                <li><code>scroll-behavior: auto</code></li>
                                <li>Applied via <code>prefers-reduced-motion</code> and <code>.motion-off</code> class</li>
                                <li>No parallax or scroll effects</li>
                            </ul>
                        </div>
                    </div>
                    <div class="alert alert-primary mt-5">
                        <strong>WCAG 2.1 AA target:</strong> Contrast, focus states, labels, ARIA, keyboard-only operation, 44px touch targets, reduced-motion respect.
                    </div>
                </div>
            </div>

            {{-- Component state examples --}}
            <div class="card mb-10">
                <div class="card-header">
                    <h3 class="card-title">Storefront Button States (Synthetic Example)</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-5">Buttons use lime accent for primary actions, hover → cream. See <code>resources/css/storefront.css</code> <code>.btn-*</code> classes.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <button type="button" class="btn btn-sm" style="background: #c9ee19; border: 1px solid #c9ee19; color: #1c2016; padding: 0 1.25rem; height: 2.9rem; display: inline-flex; align-items: center; gap: 0.6rem; font-weight: 500; transition: all 0.25s;">
                            Primary Action
                        </button>
                        <button type="button" class="btn btn-sm" style="background: #e4e8da; border: 1px solid #e4e8da; color: #1c2016; padding: 0 1.25rem; height: 2.9rem; display: inline-flex; align-items: center; gap: 0.6rem; font-weight: 500;">
                            Hover State (Cream)
                        </button>
                        <button type="button" class="btn btn-sm" style="background: transparent; border: 1px solid currentColor; color: #19191d; padding: 0 1.25rem; height: 2.9rem; display: inline-flex; align-items: center; gap: 0.6rem; font-weight: 500;">
                            Secondary
                        </button>
                        <button type="button" class="btn btn-sm" disabled style="background: #c9ee19; border: 1px solid #c9ee19; color: #1c2016; padding: 0 1.25rem; height: 2.9rem; display: inline-flex; align-items: center; gap: 0.6rem; font-weight: 500; opacity: 0.6; pointer-events: none;">
                            Disabled
                        </button>
                    </div>
                </div>
            </div>

            {{-- Documentation references --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Documentation</h3>
                </div>
                <div class="card-body">
                    <div class="row g-5">
                        <div class="col-md-6">
                            <h5 class="text-gray-800 mb-3">Design System Docs</h5>
                            <ul class="list-unstyled text-muted">
                                <li class="mb-2">📄 <code>docs/design/TOKENS.md</code> — Full token inventory</li>
                                <li class="mb-2">📄 <code>docs/design/ROUTES.md</code> — Route register</li>
                                <li class="mb-2">📄 <code>tailwind.config.js</code> — Tailwind extensions</li>
                                <li class="mb-2">📄 <code>resources/css/storefront.css</code> — Custom CSS</li>
                                <li class="mb-2">📄 <code>resources/views/components/storefront/</code> — Blade components</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-gray-800 mb-3">Phase 0 Evidence</h5>
                            <ul class="list-unstyled text-muted">
                                <li class="mb-2">📸 <code>docs/audit/baseline-screenshots/</code> — 375/768/1440px</li>
                                <li class="mb-2">📋 <code>docs/ledger/IMPLEMENTATION_LEDGER.md</code></li>
                                <li class="mb-2">📋 <code>docs/audit/REPO_AUDIT.md</code></li>
                                <li class="mb-2">🧪 <code>tests/Feature/Storefront/LanguageAuditTest.php</code></li>
                            </ul>
                        </div>
                    </div>
                    <div class="alert alert-warning mt-5">
                        <strong>Preservation rule (§2.2):</strong> Design system is non-negotiable. Change only: brand tokens (after client approval), content, IA, domain-specific screens. New ERP screens reuse existing components. No second CSS framework.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
