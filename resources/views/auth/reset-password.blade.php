@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <h1>New password</h1>
        <p class="lead">Choose a password for this studio account.</p>

        @if ($errors->any())
            <p class="alert alert-danger" role="alert">Check the highlighted fields.</p>
        @endif

        <div class="fv-row">
            <label class="caption" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="username" class="input" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="fv-row">
            <label class="caption" for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" class="input" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')<p id="password-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="fv-row">
            <label class="caption" for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="input" required>
        </div>

        <button type="submit" class="btn-primary">Reset password</button>
    </form>
@endsection
