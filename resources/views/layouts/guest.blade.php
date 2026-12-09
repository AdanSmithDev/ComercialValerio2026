<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', "Comercial's Valerio")</title>
    <x-layout.theme-init />
    @vite(['resources/css/app.scss', 'resources/js/auth.js'])
</head>
<body data-page="login">
    @yield('content')
</body>
</html>
