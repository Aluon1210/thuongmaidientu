@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Laravel')" translate="no" {{ $attributes }}>
        <x-slot name="logo" class="relative flex aspect-square size-8 items-center justify-center rounded-md border border-zinc-200 bg-white dark:border-zinc-600 dark:bg-zinc-800">
            <x-app-logo-icon class="size-5 fill-current text-zinc-700 dark:text-zinc-200" />
            <span aria-hidden="true" class="absolute right-1 top-1 size-1.5 rounded-full bg-[#A9566A] ring-2 ring-white dark:bg-[#E2B6C0] dark:ring-zinc-800"></span>
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name', 'Laravel')" translate="no" {{ $attributes }}>
        <x-slot name="logo" class="relative flex aspect-square size-8 items-center justify-center rounded-md border border-zinc-200 bg-white dark:border-zinc-600 dark:bg-zinc-800">
            <x-app-logo-icon class="size-5 fill-current text-zinc-700 dark:text-zinc-200" />
            <span aria-hidden="true" class="absolute right-1 top-1 size-1.5 rounded-full bg-[#A9566A] ring-2 ring-white dark:bg-[#E2B6C0] dark:ring-zinc-800"></span>
        </x-slot>
    </flux:brand>
@endif
