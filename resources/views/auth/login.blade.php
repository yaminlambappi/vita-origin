@extends('layouts.guest')

@section('title', 'Login')

@section('content')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <h1>Sign in</h1>
        <p class="lead">Use your user ID and password.</p>

        @if (session('status'))
            <div class="alert" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <p class="alert alert-danger" role="alert">Check the highlighted fields.</p>
        @endif

        <div class="fv-row">
            <label class="caption" for="userid">User ID</label>
            <input type="text" id="userid" name="userid" value="{{ old('userid') }}" autocomplete="username" class="input" required autofocus @error('userid') aria-invalid="true" aria-describedby="userid-error" @enderror>
            @error('userid')<p id="userid-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="fv-row">
            <label class="caption" for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" class="input" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')<p id="password-error" class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="access-row">
            <label class="access-check">
                <input type="checkbox" name="remember" value="1">
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="text-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-primary">Sign in</button>

        <div style="margin-top:1.25rem;padding-top:1rem;border-top:1px solid rgba(157,225,255,.15);display:flex;justify-content:space-between;flex-wrap:wrap;gap:.75rem;font-size:.88rem">
            <a href="{{ route('storefront.register') }}" class="text-link">Create customer account</a>
            <a href="{{ route('storefront.inquiry') }}" class="text-link">Apply for dealership</a>
        </div>
    </form>
@endsection
