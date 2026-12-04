<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante digital · ElectroFix</title>
    @vite('resources/css/app.css')
</head>
<body
    class="min-h-screen bg-slate-100 p-6"
    data-comprobante-autoimpresion
>
    <main class="mx-auto max-w-3xl">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
