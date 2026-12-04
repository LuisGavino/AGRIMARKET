@extends('layouts.public')

@section('title', 'Forgot Password – AgriMarket')
@section('body_class', 'public--gradient')

@section('content')
    <section class="auth">
        <form class="auth__form" action="{{ route('password.email') }}" method="post" data-loading="Sending...">
            @csrf
            <h1>Forgot your password?</h1>
            <p class="auth__sub">Enter the e-mail address of your account and we'll send you a link to choose a new password.</p>

            <div class="auth__fields">
                @include('auth._errors')
                <div>
                    <label class="auth__label" for="email">Email address</label>
                    <input class="auth__input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </div>

                <button type="submit" class="auth__submit">Send Reset Link</button>
            </div>

            <p class="auth__switch">Remembered it? <a href="{{ route('login') }}">Back to Login</a></p>
        </form>

        @include('auth._aside')
    </section>
@endsection
