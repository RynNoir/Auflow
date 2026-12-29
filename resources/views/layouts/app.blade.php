@php
    $hasStaffBottomNav = in_array(auth()->user()?->role, [\App\Enums\Role::Kasir, \App\Enums\Role::Kurir], true);
@endphp
<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main @class(['pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:pb-6' => $hasStaffBottomNav])>
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
