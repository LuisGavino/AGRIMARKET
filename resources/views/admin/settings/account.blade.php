@extends('layouts.admin')

@section('title', 'Settings')
@section('heading', 'Account Settings')

@section('content')
@php
    $user = auth()->user();
    $parts = explode(' ', $user->name);
    $last = count($parts) > 1 ? array_pop($parts) : '';
    $first = implode(' ', $parts);
    $contactOpen = $errors->hasAny(['phone', 'country', 'address']);
@endphp
<nav class="seg-tabs">
    <a href="{{ route('admin.settings.account') }}" class="on">Account</a>
    <a href="{{ route('admin.settings.security') }}">Security</a>
</nav>

@if ($errors->any())
    <div class="errors" role="alert">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
@endif

<section class="panel">
    <h2>Profile Information</h2>

    <form action="{{ route('admin.settings.avatar') }}" method="post" enctype="multipart/form-data" class="profile-pic">
        @csrf
        <img src="{{ $user->avatarUrl('images/avatar.jpg') }}" alt="">
        <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp" hidden>
        <button type="button" class="btn btn--secondary" data-pick-file="avatar">Change Pictures <x-admin.icon name="edit" :size="22" :stroke="1.5" /></button>
    </form>

    <form action="{{ route('admin.settings.profile') }}" method="post">
        @csrf @method('PUT')
        <div class="grid-3">
            <div class="fld"><label for="first">First Name</label><input class="in" id="first" name="first_name" value="{{ old('first_name', $first) }}" required></div>
            <div class="fld"><label for="last">Last Name</label><input class="in" id="last" name="last_name" value="{{ old('last_name', $last) }}"></div>
            <div class="fld"><label for="email">Email</label><input class="in" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
        </div>
        <div class="grid-3 two">
            <div class="fld"><label for="gender">Gender</label><input class="in" id="gender" name="gender" value="{{ old('gender', $user->gender) }}"></div>
            <div class="fld"><label for="dob">Date Birthday</label><input class="in" id="dob" name="birthday" type="date" value="{{ old('birthday', $user->birthday?->format('Y-m-d')) }}"></div>
        </div>
        <div class="actions">
            <button class="btn btn--primary" type="submit">Update</button>
            <a class="cancel" href="{{ route('admin.settings.account') }}">Cancel</a>
        </div>
    </form>
</section>

<section class="panel">
    <div class="row-h">
        <h2>Contact Detail</h2>
        <button type="button" class="btn btn--secondary" data-unlock="contact-form">Edit <x-admin.icon name="edit" :size="22" :stroke="1.5" /></button>
    </div>
    <form action="{{ route('admin.settings.contact') }}" method="post" id="contact-form">
        @csrf @method('PUT')
        <div class="grid-3">
            @foreach (['phone' => 'Phone Number', 'country' => 'Country', 'address' => 'Address'] as $field => $label)
                <div class="fld"><label for="{{ $field }}">{{ $label }}</label><input @class(['in', 'ro' => ! $contactOpen]) id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->{$field}) }}" @disabled(! $contactOpen)></div>
            @endforeach
        </div>
        <div class="actions" @if (! $contactOpen) hidden @endif>
            <button class="btn btn--primary" type="submit">Save</button>
            <a class="cancel" href="{{ route('admin.settings.account') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
