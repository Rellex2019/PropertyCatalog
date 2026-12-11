<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.png" type="image/png" sizes="120x120">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
        <meta name="theme-color" content="">
        <meta name="description" content="Ksenia Homes — каталог квартир, домов и коммерческой недвижимости. Найдите объект под ваш бюджет.">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            (() => {
                let stored = null;

                try {
                    stored = localStorage.getItem('theme');
                } catch (error) {
                    stored = null;
                }

                const requested = new URLSearchParams(window.location.search).get('theme');
                const dark = requested === 'dark'
                    || (requested !== 'light' && stored === 'dark');

                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            })();
        </script>

        <title inertia>{{ config('app.name', 'Ksenia Homes') }}</title>

        <!-- Fonts -->
        <link rel="preload" href="/fonts/figtree/figtree-400.ttf" as="font" type="font/ttf" crossorigin>
        <link rel="preload" href="/fonts/figtree/figtree-500.ttf" as="font" type="font/ttf" crossorigin>
        <link rel="preload" href="/fonts/figtree/figtree-600.ttf" as="font" type="font/ttf" crossorigin>
        <!-- Scripts -->
        @routes
        @vite(['resources/js/admin.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="bg-surface-page font-sans text-content antialiased">
        @inertia
    </body>
</html>
