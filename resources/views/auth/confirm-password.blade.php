@extends('layouts.guest')

@section('title', 'Confirm Password')

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <h1>Confirm password</h1>
        <p class="lead">This is a secure area. Confirm your password to continue.</p>

        @if ($errors->any())
            <p class="alert alert-danger" role="alert">Check the highlighted fields.</p>
        @endif

        <div class="fv-row">
            <label class="caption" for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" class="input" required autofocus @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')<p id="password-error" class="field-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn-primary">Confirm</button>
    </form>
@endsection
