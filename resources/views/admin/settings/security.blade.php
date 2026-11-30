@extends('layouts.admin')

@section('title', 'Settings · Security')
@section('heading', 'Account Settings')

@section('content')
<nav class="seg-tabs">
    <a href="{{ route('admin.settings.account') }}">Account</a>
    <a href="{{ route('admin.settings.security') }}" class="on">Security</a>
</nav>

<section class="panel pw">
    <h2>Password</h2>

    @if ($errors->any())
        <div class="errors" role="alert">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
    @endif

    <form action="{{ route('admin.settings.password') }}" method="post">
        @csrf @method('PUT')
        <div class="grid-3">
            @foreach (['old_password' => 'Old Password', 'new_password' => 'New Password', 'confirm_password' => 'Confirm Password'] as $i => $label)
                <div class="fld">
                    <label for="pw{{ $i }}">{{ $label }}</label>
                    <div class="in" style="padding-right:12px">
                        <input id="pw{{ $i }}" name="{{ $i }}" required type="password" style="border:0;outline:0;width:100%;font:inherit;background:none" autocomplete="off">
                        <button type="button" aria-label="Show / hide password" onclick="const f=this.previousElementSibling;f.type=f.type==='password'?'text':'password'">
                            <x-admin.icon name="eye-off" :size="24" :stroke="1.5" />
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <ul class="rules" style="margin-top:20px">
            <li><x-admin.icon name="check-circle" :size="26" :stroke="1.5" /> Minimum 8 characters.</li>
            <li><x-admin.icon name="check-circle" :size="26" :stroke="1.5" /> Use combination of uppercase and lowercase letters.</li>
            <li><x-admin.icon name="check-circle" :size="26" :stroke="1.5" /> Use of special characters (e.g., !, @, #, $, %)</li>
        </ul>

        <div class="actions">
            <button class="btn-blue" type="submit">Update Password</button>
            <a class="cancel" href="{{ route('admin.settings.security') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
