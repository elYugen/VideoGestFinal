@props(['title' => null])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#09090c">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="CreatorOS">

<title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

{{-- Thème sombre par défaut ; appliqué avant le rendu pour éviter tout flash. --}}
<script>
    (() => {
        try {
            if (localStorage.getItem('creatoros-theme') === 'light') {
                document.documentElement.classList.remove('dark');
            }
        } catch {}
    })();
</script>

@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
