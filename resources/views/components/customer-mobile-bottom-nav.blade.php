@php
    $pelangganNav = Auth::guard('pelanggan')->user();
    $isHome = request()->routeIs('home');
    $isPesan = request()->routeIs('pelanggan.pesan');
    $isRiwayat = request()->routeIs('pelanggan.riwayat');
    $isAkun = request()->routeIs('pelanggan.password.edit', 'customer.phone.edit', 'customer.login');

    $akunRoute = match (true) {
        $pelangganNav === null => route('customer.login'),
        ! $pelangganNav->no_hp => route('customer.phone.edit'),
        $pelangganNav->hasPassword() => route('pelanggan.password.edit'),
        default => route('pelanggan.riwayat'),
    };
@endphp

<nav
    class="fixed inset-x-0 bottom-0 z-50 border-t border-line bg-white/95 backdrop-blur-lg shadow-[0_-4px_20px_-8px_rgba(12,74,110,0.12)] md:hidden pb-[max(0.25rem,env(safe-area-inset-bottom))]"
    aria-label="{{ __('Navigasi mobile pelanggan') }}"
    data-test="customer-mobile-bottom-nav"
>
    <div class="grid grid-cols-4 px-1.5 pt-1.5">
        <a
            href="{{ route('home') }}"
            class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] whitespace-nowrap transition {{ $isHome ? 'font-bold text-primary' : 'font-medium text-muted' }}"
        >
            <span class="flex h-7 w-12 items-center justify-center rounded-full transition {{ $isHome ? 'bg-primary-soft text-primary' : '' }}">
                <flux:icon.home variant="{{ $isHome ? 'solid' : 'outline' }}" class="size-5" />
            </span>
            <span>{{ __('Beranda') }}</span>
        </a>

        <a
            href="{{ route('pelanggan.pesan') }}"
            class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] whitespace-nowrap transition {{ $isPesan ? 'font-bold text-primary' : 'font-medium text-muted' }}"
        >
            <span class="flex h-7 w-12 items-center justify-center rounded-full transition {{ $isPesan ? 'bg-primary-soft text-primary' : '' }}">
                <flux:icon.shopping-cart variant="{{ $isPesan ? 'solid' : 'outline' }}" class="size-5" />
            </span>
            <span>{{ __('Pesan') }}</span>
        </a>

        <a
            href="{{ route('pelanggan.riwayat') }}"
            class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] whitespace-nowrap transition {{ $isRiwayat ? 'font-bold text-primary' : 'font-medium text-muted' }}"
        >
            <span class="flex h-7 w-12 items-center justify-center rounded-full transition {{ $isRiwayat ? 'bg-primary-soft text-primary' : '' }}">
                <flux:icon.clipboard-document-list variant="{{ $isRiwayat ? 'solid' : 'outline' }}" class="size-5" />
            </span>
            <span>{{ __('Pesanan') }}</span>
        </a>

        <a
            href="{{ $akunRoute }}"
            class="relative flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-xl py-1 text-[11px] whitespace-nowrap transition {{ $isAkun ? 'font-bold text-primary' : 'font-medium text-muted' }}"
        >
            <span class="relative flex h-7 w-12 items-center justify-center rounded-full transition {{ $isAkun ? 'bg-primary-soft text-primary' : '' }}">
                <flux:icon.user variant="{{ $isAkun ? 'solid' : 'outline' }}" class="size-5" />
                @if($pelangganNav && ! $pelangganNav->no_hp)
                    <span class="absolute top-0.5 right-2.5 size-2 rounded-full bg-warning ring-2 ring-white"></span>
                @endif
            </span>
            <span>{{ $pelangganNav ? __('Akun') : __('Masuk') }}</span>
        </a>
    </div>
</nav>
