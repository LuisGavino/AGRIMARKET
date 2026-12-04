<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · AgriMarket</title>
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin">
    <div class="admin-shell">
        <x-admin.sidebar />

        <main class="main">
            @include('partials.flash')
            @foreach (['delete', 'status'] as $key)
                @error($key)<div class="errors" role="alert">{{ $message }}</div>@enderror
            @endforeach
            <h1 class="page-title">@yield('heading')</h1>
            @yield('content')
        </main>
    </div>
    @include('partials.confirm-modal')
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
