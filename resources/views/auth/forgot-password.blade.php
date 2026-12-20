@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <h1>Reset link</h1>
        <p class="lead">Enter your email and the studio will send a password reset link.</p>

        @if (session('status'))
            <div class="alert" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <p class="alert alert-danger" role="alert">Check the highlighted fields.</p>
        @endif

        <div class="fv-row">
            <label class="caption" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" class="input" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="access-row">
            <button type="submit" class="btn-primary">Send reset link</button>
            <a href="{{ route('login') }}" class="text-link">Cancel</a>
        </div>
    </form>
@endsection
