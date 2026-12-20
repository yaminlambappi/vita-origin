@extends('layouts.base')
@section('title', 'Portfolio profile')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Portfolio profile']]; @endphp
@section('content')
    <div class="col-lg-10 offset-lg-1"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('portfolio-profile.update') }}">
            @csrf @method('PUT')
            @foreach (['name' => 'Name', 'title' => 'Title', 'location' => 'Location', 'availability' => 'Availability', 'email' => 'Email', 'seo_title' => 'SEO title'] as $name => $label)
                <div class="mb-4"><label class="form-label">{{ $label }}</label><input class="form-control" name="{{ $name }}" value="{{ old($name, $profile->$name) }}" @if(in_array($name, ['name','title'])) required @endif></div>
            @endforeach
            <div class="mb-4"><label class="form-label">Introduction</label><textarea class="form-control" name="introduction" rows="5" required>{{ old('introduction', $profile->introduction) }}</textarea></div>
            <div class="mb-4"><label class="form-label">Philosophy</label><textarea class="form-control" name="philosophy" rows="4">{{ old('philosophy', $profile->philosophy) }}</textarea></div>
            <div class="mb-4"><label class="form-label">Highlights, one per line</label><textarea class="form-control" name="highlights" rows="4">{{ old('highlights', implode("\n", $profile->highlights ?? [])) }}</textarea></div>
            <div class="mb-4"><label class="form-label">What I can build, one per line</label><textarea class="form-control" name="can_build" rows="4">{{ old('can_build', implode("\n", $profile->can_build ?? [])) }}</textarea></div>
            <h3 class="h6">Working process</h3>
            @foreach (array_pad($profile->process_steps ?? [], 4, ['title' => '', 'body' => '']) as $step)
                <div class="row mb-2"><div class="col-md-4"><input class="form-control" name="step_title[]" value="{{ $step['title'] ?? '' }}"></div><div class="col-md-8"><input class="form-control" name="step_body[]" value="{{ $step['body'] ?? '' }}"></div></div>
            @endforeach
            <h3 class="h6 mt-4">Social links</h3>
            @foreach (array_pad($profile->social_links ?? [], 4, ['network' => '', 'url' => '']) as $link)
                <div class="row mb-2"><div class="col-md-4"><input class="form-control" name="social_network[]" value="{{ $link['network'] ?? '' }}" placeholder="GitHub"></div><div class="col-md-8"><input class="form-control" name="social_url[]" value="{{ $link['url'] ?? '' }}" placeholder="https://"></div></div>
            @endforeach
            <div class="mb-4 mt-4"><label class="form-label">Photograph</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
            <div class="mb-4"><label class="form-label">Resume / CV</label><input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">@if($profile->resume_name)<div class="form-text">Current file: {{ $profile->resume_name }}</div>@endif</div>
            <div class="mb-4"><label class="form-label">SEO description</label><textarea class="form-control" name="seo_description" rows="2">{{ old('seo_description', $profile->seo_description) }}</textarea></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $profile->is_published))> Portfolio is public</label>
            <div><button class="btn btn-primary">Save profile</button></div>
        </form>
    </div></div></div>
@endsection
