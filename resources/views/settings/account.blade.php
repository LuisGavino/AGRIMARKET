@extends('layouts.app')

@section('title', 'Account Settings – AgriMarket')

@php
    $user = auth()->user();
    $parts = explode(' ', $user->name);
    $last = count($parts) > 1 ? array_pop($parts) : '';
    $first = implode(' ', $parts);
    $contactOpen = $errors->hasAny(['phone', 'country', 'address']);
@endphp

@section('content')
    <div class="app-content settings">
        <h1>Account Settings</h1>

        @include('settings._tabs')

        @if ($errors->any())
            <div class="errors" role="alert"><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif

        <section class="card">
            <h2>Profile Information</h2>

            <form action="{{ route('settings.avatar') }}" method="post" enctype="multipart/form-data" class="profile-pic">
                @csrf
                <img src="{{ $user->avatarUrl() }}" alt="Profile picture">
                <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp" hidden>
                <button type="button" class="btn btn--secondary btn--sm" data-pick-file="avatar">Change Pictures <x-icon name="edit" :size="18" /></button>
            </form>

            <form action="{{ route('settings.profile') }}" method="post" class="form-stack">
                @csrf @method('PUT')
                <div class="form-row form-row--3">
                    <x-field label="First Name" name="first_name" :value="old('first_name', $first)" />
                    <x-field label="Last Name" name="last_name" :value="old('last_name', $last)" />
                    <x-field label="Email" name="email" type="email" :value="old('email', $user->email)" />
                </div>
                <div class="form-row form-row--3">
                    <x-field label="Gender" name="gender" :value="old('gender', $user->gender)" />
                    <x-field label="Date Birthday" name="birthday" type="date" :value="old('birthday', $user->birthday?->format('Y-m-d'))" />
                </div>

                <div class="settings__cta">
                    <button type="submit" class="btn btn--primary">Update</button>
                    <a href="{{ route('settings.account') }}" class="link">Cancel</a>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card__header">
                <h2>Contact Detail</h2>
                <button type="button" class="btn btn--secondary btn--sm" data-unlock="contact-form">Edit <x-icon name="edit" :size="18" /></button>
            </div>

            <form action="{{ route('settings.contact') }}" method="post" id="contact-form">
                @csrf @method('PUT')
                <div class="form-row form-row--3">
                    <x-field label="Phone Number" name="phone" :value="old('phone', $user->phone)" :disabled="! $contactOpen" />
                    <x-field label="Country" name="country" :value="old('country', $user->country)" :disabled="! $contactOpen" />
                    <x-field label="Address" name="address" :value="old('address', $user->address)" :disabled="! $contactOpen" />
                </div>
                <div class="settings__cta" @if (! $contactOpen) hidden @endif>
                    <button type="submit" class="btn btn--primary">Save</button>
                    <a href="{{ route('settings.account') }}" class="link">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection
