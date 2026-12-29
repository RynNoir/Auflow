@props([
    'sidebar' => false,
    'href' => null,
])

@if($sidebar)
    <flux:sidebar.brand :name="config('app.name', 'Auflow')" :href="$href" {{ $attributes->class('text-primary!') }}>
        <x-slot name="logo" class="flex aspect-square size-9 shrink-0 items-center justify-center sm:size-10">
            <img
                src="{{ asset('images/logo_auflow.png') }}"
                alt="Logo {{ config('app.name', 'Auflow') }}"
                class="size-full object-contain"
            />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand :name="config('app.name', 'Auflow')" :href="$href" {{ $attributes->class('text-primary! me-0! gap-2!') }}>
        <x-slot name="logo" class="flex aspect-square size-9 shrink-0 items-center justify-center sm:size-10">
            <img
                src="{{ asset('images/logo_auflow.png') }}"
                alt="Logo {{ config('app.name', 'Auflow') }}"
                class="size-full object-contain"
            />
        </x-slot>
    </flux:brand>
@endif
