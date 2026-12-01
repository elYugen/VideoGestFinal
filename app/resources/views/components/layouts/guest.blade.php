@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-dvh">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-48 left-1/2 h-[520px] w-[820px] -translate-x-1/2 rounded-full bg-accent/15 blur-[120px]"></div>
    </div>

    <main class="relative flex min-h-dvh items-center justify-center px-4 py-12">
        {{ $slot }}
    </main>
</body>
</html>
