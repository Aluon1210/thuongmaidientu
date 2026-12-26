<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=be-vietnam-pro:400,500,600,700|bricolage-grotesque:700&display=swap">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.ngon-ngu')
    </head>
    {{-- Khong dung @fluxAppearance: cac trang dang nhap luon nen sang cung mau voi trang cua hang. --}}
    <body class="min-h-screen antialiased text-[#1d1d1f] bg-white" style="font-family: 'Be Vietnam Pro', system-ui, sans-serif; --color-accent: #a9566a; --color-accent-content: #873d52; --color-accent-foreground: #fff">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-4 md:p-10">
            <x-chon-ngon-ngu />
            {{-- Tai lai ca trang (khong wire:navigate) vi trang cua hang dung bo kieu khac. --}}
            <a href="{{ route('home') }}" class="text-4xl font-bold tracking-tight" translate="no" style="font-family: 'Bricolage Grotesque', 'Be Vietnam Pro', sans-serif">{{ config('app.name', 'Laravel') }}<span class="text-[#A9566A]">.</span></a>
            <main class="w-full max-w-md rounded-[20px] border border-[#e5e5ea] bg-white p-6 md:p-8">
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
