<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('assets/logo/logo.png') }}">
        <title>AntaCheck</title>
        @unless (app()->environment('testing'))
            @viteReactRefresh
            @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @endunless
    </head>
    <body>
        <div id="app" @isset($userName) data-user="{{ $userName }}" @endisset></div>
    </body>
</html>
