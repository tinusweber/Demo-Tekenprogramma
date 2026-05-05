<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class', 'app-page')">
    @if (session('status') || $errors->any())
        <div class="flash-stack" aria-live="polite">
            @if (session('status'))
                <div class="flash flash--success" data-notification>
                    <div class="notification__content">{{ session('status') }}</div>
                    <button type="button" class="notification__close" data-notification-close aria-label="Notificatie sluiten">x</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="flash flash--error" data-notification>
                    <div class="notification__content">
                        <strong>Controleer de invoer.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="notification__close" data-notification-close aria-label="Notificatie sluiten">x</button>
                </div>
            @endif
        </div>
    @endif

    @yield('content')
</body>
</html>
