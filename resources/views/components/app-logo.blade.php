@props([
    'sidebar' => false,
    'href' => null,
])

@if($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Auflow')" :href="$href" {{ $attributes->class('text-primary!') }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-primary text-white">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name', 'Auflow')" :href="$href" {{ $attributes->class('text-primary! me-0!') }}>
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center rounded-lg bg-primary text-white">
            <x-app-logo-icon class="size-5" />
        </x-slot>
    </flux:brand>
@endif
