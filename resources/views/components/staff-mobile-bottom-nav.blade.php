@php
    $staffUser = auth()->user();
    $role = $staffUser?->role;

    $items = match ($role) {
        \App\Enums\Role::Kasir => [
            [
                'label' => __('Walk-in'),
                'route' => route('kasir.transaksi'),
                'active' => request()->routeIs('kasir.transaksi*'),
                'icon' => 'banknotes',
            ],
            [
                'label' => __('COD'),
                'route' => route('kasir.pesanan-cod'),
                'active' => request()->routeIs('kasir.pesanan-cod*'),
                'icon' => 'truck',
            ],
            [
                'label' => __('Pesanan'),
                'route' => route('cabang.pesanan'),
                'active' => request()->routeIs('cabang.pesanan*'),
                'icon' => 'clipboard-document-list',
            ],
            [
                'label' => __('Setoran'),
                'route' => route('kasir.canvassing'),
                'active' => request()->routeIs('kasir.canvassing*'),
                'icon' => 'check-badge',
            ],
        ],
        \App\Enums\Role::Kurir => [
            [
                'label' => __('Tugas'),
                'route' => route('kurir.tugas'),
                'active' => request()->routeIs('kurir.tugas*'),
                'icon' => 'truck',
            ],
            [
                'label' => __('QRIS'),
                'route' => route('kurir.qris'),
                'active' => request()->routeIs('kurir.qris'),
                'icon' => 'qr-code',
            ],
            [
                'label' => __('Canvassing'),
                'route' => route('kurir.canvassing'),
                'active' => request()->routeIs('kurir.canvassing*'),
                'icon' => 'banknotes',
            ],
        ],
        default => [],
    };
@endphp

@if ($items !== [])
    <nav
        class="fixed inset-x-0 bottom-0 z-50 border-t border-line bg-white/95 backdrop-blur-lg shadow-[0_-4px_20px_-8px_rgba(12,74,110,0.12)] lg:hidden pb-[max(0.25rem,env(safe-area-inset-bottom))]"
        aria-label="{{ __('Navigasi mobile staf') }}"
        data-test="staff-mobile-bottom-nav"
    >
        <div class="grid {{ match (count($items)) { 4 => 'grid-cols-4', 3 => 'grid-cols-3', default => 'grid-cols-2' } }} px-1.5 pt-1.5">
            @foreach ($items as $item)
                <a
                    href="{{ $item['route'] }}"
                    wire:navigate
                    class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] whitespace-nowrap transition {{ $item['active'] ? 'font-bold text-primary' : 'font-medium text-muted' }}"
                >
                    <span class="flex h-7 w-12 items-center justify-center rounded-full transition {{ $item['active'] ? 'bg-primary-soft text-primary' : '' }}">
                        <flux:icon :name="$item['icon']" :variant="$item['active'] ? 'solid' : 'outline'" class="size-5" />
                    </span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
@endif
