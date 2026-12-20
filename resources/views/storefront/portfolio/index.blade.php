@extends('storefront.layouts.app')

@section('tone', 'ink')
@section('room', 'portfolio')

@section('content')
    <section class="portfolio-feature scene" data-palette="daylight" aria-labelledby="portfolio-title">
        <h1 id="portfolio-title">{{ Str::before($studioCopy['portfolio_title'], ' ') }} @if(str_contains($studioCopy['portfolio_title'], ' '))<em>{{ Str::after($studioCopy['portfolio_title'], ' ') }}</em>@endif</h1>
        <div class="portfolio-feature-layout">
            <div class="portfolio-feature-copy">
                <div class="portfolio-feature-meta">
                    <strong>{{ $profile->name }}</strong>
                    @if ($profile->location)<span>{{ $profile->location }}</span>@endif
                </div>
                @if ($profile->title)<p class="portfolio-feature-role">{{ $profile->title }}</p>@endif
                <p class="portfolio-feature-lead">{{ $studioCopy['portfolio_lead'] }}</p>
                @if ($profile->publicIntroduction())<p>{{ $profile->publicIntroduction() }}</p>@endif

                @if ($profile->availability || $profile->email)
                    <dl class="fact-register">
                        @if ($profile->availability)
                            <div><dt class="mono">Availability</dt><dd>{{ $profile->availability }}</dd></div>
                        @endif
                        @if ($profile->email)
                            <div><dt class="mono">Email</dt><dd><a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></dd></div>
                        @endif
                    </dl>
                @endif

                <div class="portfolio-actions">
                    @if ($profile->resume_path)
                        <a href="{{ route('storefront.portfolio.resume') }}" class="text-link">Download CV</a>
                    @endif
                    <a href="{{ route('storefront.inquiry') }}" class="catalog-button">Work together <span aria-hidden="true">↗</span></a>
                    @foreach ($profile->social_links ?? [] as $link)
                        <a href="{{ $link['url'] }}" class="text-link" rel="me noopener">{{ $link['network'] }}</a>
                    @endforeach
                </div>
            </div>
            <figure class="portfolio-feature-image" data-chapter-arrival>
                @if ($portrait = $profile->photoUrl())
                    <img src="{{ $portrait }}" alt="{{ $profile->name }}" width="640" height="800" fetchpriority="high">
                @else
                    @if (filled($studioCopy['studio_film_poster']))<img src="{{ url($studioCopy['studio_film_poster']) }}" alt="{{ $store->brand_name }} studio" width="1200" height="502">@endif
                @endif
            </figure>
        </div>
    </section>

    @include('storefront.partials.studio-essay', ['essayTitle' => $studioCopy['portfolio_studies_title']])

    @if ($projects->isNotEmpty())
        <section class="scene exhibition" data-palette="ink" aria-labelledby="projects-heading">
            <div class="container-page">
                <p class="eyebrow">Selected work</p>
                <h2 id="projects-heading" class="chapter-title">Projects</h2>
                <div class="exhibit-list">
                    @foreach ($projects as $project)
                        @include('storefront.partials.project-exhibit')
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($profile->highlights)
        <section class="scene reasons" data-palette="paper" aria-labelledby="highlights-heading">
            <div class="container-page">
                <p class="eyebrow">Highlights</p>
                <h2 id="highlights-heading" class="chapter-title">Career highlights</h2>
                <ul class="cut-list">
                    @foreach ($profile->highlights as $highlight)
                        <li data-anchor>{{ $highlight }}</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($skills->isNotEmpty())
        <section class="scene register" data-palette="paper" aria-labelledby="skills-heading">
            <div class="container-page">
                <header class="register-head">
                    <p class="eyebrow">Technology</p>
                    <h2 id="skills-heading" class="chapter-title">Technical skills</h2>
                </header>
                <div class="skill-catalogue">
                    @foreach ($skills as $category => $items)
                        <div>
                            <h3 class="mono">{{ $category }}</h3>
                            <ul>
                                @foreach ($items as $skill)
                                    <li>
                                        <span class="skill-name">{{ $skill->name }}</span>
                                        @if ($skill->proficiency_label)<span class="skill-level">{{ $skill->proficiency_label }}</span>@endif
                                        @if ($skill->description)<span class="skill-note">{{ $skill->description }}</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($experience->isNotEmpty())
        <section class="scene experience-scene" data-palette="ink" aria-labelledby="experience-heading">
            <div class="container-page">
                <header class="experience-head">
                    <p class="eyebrow">Career</p>
                    <h2 id="experience-heading" class="chapter-title">Experience</h2>
                </header>
                <ol class="experience-ledger">
                    @foreach ($experience as $job)
                        @php
                            $responsibilities = $job->responsibilityLines();
                            $achievements = $job->achievementLines();
                            $employmentType = \App\Models\WorkExperience::TYPES[$job->employment_type] ?? $job->employment_type;
                        @endphp
                        <li class="experience-item" data-anchor>
                            <div class="experience-meta">
                                <div class="experience-period-row">
                                    <span class="experience-index mono">{{ sprintf('%02d', $loop->iteration) }}</span>
                                    <span class="experience-period mono">{{ $job->period() }}</span>
                                    @if ($job->is_current)
                                        <span class="experience-badge mono">Current</span>
                                    @endif
                                </div>
                                <p class="experience-company">{{ $job->company }}</p>
                                @if ($employmentType)
                                    <p class="experience-type mono">{{ $employmentType }}</p>
                                @endif
                            </div>

                            <div class="experience-body">
                                <h3 class="experience-role">{{ $job->position }}</h3>

                                @if ($responsibilities !== [])
                                    <div class="experience-group">
                                        @if ($achievements !== [])
                                            <h4 class="experience-label mono">Responsibilities</h4>
                                        @endif
                                        <ul @class(['experience-bullets', 'is-two-col' => count($responsibilities) >= 5])>
                                            @foreach ($responsibilities as $line)
                                                <li>{{ $line }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if ($achievements !== [])
                                    <div class="experience-group">
                                        <h4 class="experience-label mono">Key achievements</h4>
                                        <ul @class(['experience-bullets', 'is-two-col' => count($achievements) >= 5])>
                                            @foreach ($achievements as $line)
                                                <li>{{ $line }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if (! empty($job->technologies))
                                    <ul class="experience-tech" aria-label="Technologies used">
                                        @foreach ($job->technologies as $tech)
                                            <li class="mono">{{ $tech }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($education->isNotEmpty())
        <section class="scene register" data-palette="paper" aria-labelledby="education-heading">
            <div class="container-page">
                <p class="eyebrow">Formation</p>
                <h2 id="education-heading" class="chapter-title">Education</h2>
                <ul class="cut-list">
                    @foreach ($education as $item)
                        <li>
                            <strong>{{ $item->degree }}</strong>
                            <span>{{ $item->institution }}@if ($item->period) · {{ $item->period }}@endif</span>
                            @if ($item->details)<p>{{ $item->details }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($profile->can_build)
        <section class="scene reasons" data-palette="paper" aria-labelledby="build-heading">
            <div class="container-page">
                <p class="eyebrow">Capability</p>
                <h2 id="build-heading" class="chapter-title">What I can build</h2>
                <ul class="cut-list">
                    @foreach ($profile->can_build as $item)<li><i class="stage-anchor cut-anchor" data-anchor="left" aria-hidden="true"></i>{{ $item }}</li>@endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($profile->philosophy)
        <section class="scene statement" data-palette="ink" aria-labelledby="philosophy-heading">
            <i class="stage-anchor statement-anchor" data-anchor aria-hidden="true"></i>
            <div class="container-page statement-grid">
                <h2 id="philosophy-heading" class="eyebrow">Development philosophy</h2>
                <p class="statement-text whitespace-pre-line">{{ $profile->philosophy }}</p>
            </div>
        </section>
    @endif

    @if ($profile->process_steps)
        <section class="scene method" data-palette="paper" aria-labelledby="way-heading">
            <div class="container-page">
                <p class="eyebrow">Method</p>
                <h2 id="way-heading" class="chapter-title">Working process</h2>
                <ol class="method-track">
                    @foreach ($profile->process_steps as $step)
                        <li>
                            <span class="method-node" data-anchor aria-hidden="true"></span>
                            <span class="mono">Stage {{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @include('storefront.partials.studio-fan')

    <section class="scene close" data-palette="ink" aria-labelledby="invite-heading">
        <div class="container-page close-grid">
            <p class="eyebrow">Invitation</p>
            <h2 id="invite-heading" class="close-title">{{ $studioCopy['portfolio_cta_title'] }}</h2>
            <div class="close-brief">
                <p>{{ $studioCopy['portfolio_cta_body'] }}</p>
                <a href="{{ route('storefront.inquiry') }}" class="transmit transmit-light"><span>{{ $studioCopy['inquiry_title'] }}</span><i aria-hidden="true"></i></a>
            </div>
        </div>
        <i class="stage-anchor close-anchor" data-anchor aria-hidden="true"></i>
    </section>
@endsection
