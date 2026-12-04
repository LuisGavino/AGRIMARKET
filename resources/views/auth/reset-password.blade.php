@extends('layouts.public')

@section('title', 'Reset Password – AgriMarket')
@section('body_class', 'public--gradient')

@section('content')
    <section class="auth">
        <form class="auth__form" action="{{ route('password.update') }}" method="post">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <h1>Choose a new password</h1>
            <p class="auth__sub">Enter your e-mail address and your new password.</p>

            <div class="auth__fields">
                @include('auth._errors')
                <div>
                    <label class="auth__label" for="email">Email address</label>
                    <input class="auth__input" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
                </div>
                <div>
                    <label class="auth__label" for="password">New password</label>
                    <input class="auth__input" id="password" name="password" type="password" autocomplete="new-password" required autofocus>
                </div>
                <div>
                    <label class="auth__label" for="password_confirmation">Confirm new password</label>
                    <input class="auth__input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>

                <button type="submit" class="auth__submit">Reset Password</button>
            </div>

            <p class="auth__switch"><a href="{{ route('login') }}">Back to Login</a></p>
        </form>

        @include('auth._aside')
    </section>
@endsection
