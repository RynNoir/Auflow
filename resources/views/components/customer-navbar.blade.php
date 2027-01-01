@props([
    'whatsappUrl' => null,
    'floating' => false,
])

@php
    $resolvedWhatsappUrl = $whatsappUrl ?? app(\App\Services\KontakAdminService::class)->tautan('Halo CV. Aufa, saya ingin memesan air galon Auflow.');
@endphp

<header
    @class([
        'sticky z-50 w-full',
        'top-2.5 px-3 sm:top-4 sm:px-6 lg:px-8' => $floating,
        'top-0 border-b border-line bg-white/95 backdrop-blur-sm shadow-xs' => ! $floating,
    ])
    id="customer-navbar"
    @if ($floating) data-floating-nav="true" @endif
>
    <div
        id="customer-navbar-inner"
        @class([
            'mx-auto flex max-w-7xl items-center justify-between gap-3 px-3.5 sm:gap-4 sm:px-6 lg:px-7',
            'glass-nav-panel rounded-2xl py-2 sm:py-2.5' => $floating,
            'py-2.5 sm:py-3' => ! $floating,
        ])
    >
        @if ($floating)
            <x-app-logo :href="route('home')" class="shrink-0" />

            <nav class="glass-nav-group hidden lg:flex shrink-0 items-center gap-0.5 rounded-full p-1 text-xs 2xl:text-sm" id="desktop-nav">
                <a
                    href="{{ route('home') }}#hero"
                    data-nav-section="hero"
                    @if (request()->routeIs('home')) aria-current="page" @endif
                    class="rounded-full px-2.5 xl:px-3 py-1.5 transition-all duration-200 whitespace-nowrap {{ request()->routeIs('home') ? 'font-semibold glass-nav-pill-active' : 'font-medium text-muted hover:bg-white/60 hover:text-primary' }}"
                >
                    {{ __('Beranda') }}
                </a>
                <a
                    href="{{ route('home') }}#harga"
                    data-nav-section="harga"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 font-medium text-muted hover:bg-white/60 hover:text-primary transition-all duration-200 whitespace-nowrap"
                >
                    {{ __('Layanan & Harga') }}
                </a>
                <a
                    href="{{ route('home') }}#cara-pesan"
                    data-nav-section="cara-pesan"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 font-medium text-muted hover:bg-white/60 hover:text-primary transition-all duration-200 whitespace-nowrap"
                >
                    {{ __('Cara Pesan') }}
                </a>
                <a
                    href="{{ route('home') }}#lokasi-cabang"
                    data-nav-section="lokasi-cabang"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 font-medium text-muted hover:bg-white/60 hover:text-primary transition-all duration-200 whitespace-nowrap"
                >
                    {{ __('Lokasi Cabang') }}
                </a>
                @if ($resolvedWhatsappUrl)
                    <a
                        href="{{ $resolvedWhatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded-full px-2.5 xl:px-3 py-1.5 font-medium text-muted hover:bg-white/60 hover:text-primary transition-all duration-200 whitespace-nowrap"
                    >
                        <svg class="size-4 text-success" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.101.005.24.038.376.365.144.346.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.174.086.275.072.376-.044.101-.116.433-.506.549-.679.116-.174.231-.145.39-.087s1.011.477 1.184.564c.174.087.289.13.332.203.044.072.044.419-.1 1.024z"/></svg>
                        <span>{{ __('Bantuan WhatsApp') }}</span>
                    </a>
                @endif
            </nav>
        @else
            <div class="flex items-center gap-6">
                <x-app-logo :href="route('home')" class="shrink-0" />

                <nav class="hidden md:flex items-center gap-6 text-sm" id="desktop-nav">
                    <a
                        href="{{ route('home') }}#hero"
                        data-nav-section="hero"
                        aria-current="page"
                        class="border-b-2 border-primary py-1 font-semibold text-primary transition-colors duration-150"
                    >
                        {{ __('Beranda') }}
                    </a>
                    <a
                        href="#harga"
                        data-nav-section="harga"
                        class="border-b-2 border-transparent py-1 font-medium text-muted transition-colors duration-150 hover:text-primary"
                    >
                        {{ __('Layanan & Harga') }}
                    </a>
                    <a
                        href="#cara-pesan"
                        data-nav-section="cara-pesan"
                        class="border-b-2 border-transparent py-1 font-medium text-muted transition-colors duration-150 hover:text-primary"
                    >
                        {{ __('Cara Pesan') }}
                    </a>
                    <a
                        href="#lokasi-cabang"
                        data-nav-section="lokasi-cabang"
                        class="border-b-2 border-transparent py-1 font-medium text-muted transition-colors duration-150 hover:text-primary"
                    >
                        {{ __('Lokasi Cabang') }}
                    </a>
                    @if ($resolvedWhatsappUrl)
                        <a
                            href="{{ $resolvedWhatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 py-1 font-medium text-muted transition-colors duration-150 hover:text-primary"
                        >
                            <svg class="size-4 text-success" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.101.005.24.038.376.365.144.346.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86.174.086.275.072.376-.044.101-.116.433-.506.549-.679.116-.174.231-.145.39-.087s1.011.477 1.184.564c.174.087.289.13.332.203.044.072.044.419-.1 1.024z"/></svg>
                            <span>{{ __('Bantuan WhatsApp') }}</span>
                        </a>
                    @endif
                </nav>
            </div>
        @endif

        <div class="hidden md:flex shrink-0 items-center gap-3">
            <a
                href="{{ route('pelanggan.pesan') }}"
                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-primary/20 transition hover:bg-primary-strong"
                data-test="navbar-cta-order"
            >
                <span>{{ __('Pesan Air Galon') }}</span>
            </a>

            @if($pelanggan = Auth::guard('pelanggan')->user())
                <div class="flex shrink-0 items-center gap-2.5 text-sm">
                    <div class="shrink-0">
                        <livewire:notifikasi guard="pelanggan" :key="'notifikasi-pelanggan-desktop'" />
                    </div>

                    {{-- Dropdown Profil Pelanggan agar navbar tetap rapi dan lega --}}
                    <div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="flex shrink-0 items-center gap-2 rounded-full border border-white/85 bg-white/75 p-1 pr-2.5 shadow-2xs backdrop-blur-md transition hover:bg-white cursor-pointer"
                            aria-haspopup="menu"
                            :aria-expanded="open"
                        >
                            <div class="relative shrink-0">
                                @if($pelanggan->googleAvatarUrl())
                                    <img
                                        src="{{ $pelanggan->googleAvatarUrl() }}"
                                        alt="{{ $pelanggan->nama }}"
                                        title="{{ $pelanggan->nama }}"
                                        class="size-8 shrink-0 rounded-full object-cover ring-2 ring-primary/25"
                                        referrerpolicy="no-referrer"
                                        data-test="customer-avatar-google"
                                    >
                                @else
                                    <div
                                        title="{{ $pelanggan->nama }}"
                                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-white font-bold text-xs ring-2 ring-primary/25"
                                        data-test="customer-avatar-initial"
                                    >
                                        {{ $pelanggan->avatarInitial() }}
                                    </div>
                                @endif
                                @if(! $pelanggan->no_hp)
                                    <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-warning ring-2 ring-white" title="{{ __('Lengkapi No. HP') }}"></span>
                                @endif
                            </div>
                            <flux:icon.chevron-down variant="micro" class="size-3.5 text-muted transition-transform duration-150" ::class="open && 'rotate-180'" />
                        </button>

                        <div
                            x-show="open"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            x-cloak
                            class="absolute right-0 mt-2.5 w-60 overflow-hidden rounded-2xl border border-white/90 bg-white/95 p-1.5 shadow-xl shadow-deep/10 backdrop-blur-xl z-50"
                            role="menu"
                        >
                            <div class="border-b border-line/70 px-3 py-2.5">
                                <p class="truncate text-sm font-bold text-deep">{{ $pelanggan->nama }}</p>
                                <p class="truncate text-xs text-muted">{{ $pelanggan->email ?? $pelanggan->no_hp ?? __('Pelanggan Auflow') }}</p>
                            </div>

                            <div class="flex flex-col gap-0.5 py-1.5">
                                <a
                                    href="{{ route('pelanggan.riwayat') }}"
                                    class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('pelanggan.riwayat') ? 'bg-primary-soft/60 text-primary font-semibold' : 'text-ink hover:bg-surface-low' }}"
                                    data-test="customer-riwayat-link"
                                    role="menuitem"
                                >
                                    <flux:icon.shopping-bag variant="mini" class="size-4 text-primary" />
                                    <span>{{ __('Pesanan Saya') }}</span>
                                </a>

                                @if($pelanggan->hasPassword())
                                    <a
                                        href="{{ route('pelanggan.password.edit') }}"
                                        class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('pelanggan.password.edit') ? 'bg-primary-soft/60 text-primary font-semibold' : 'text-ink hover:bg-surface-low' }}"
                                        data-test="customer-password-link"
                                        role="menuitem"
                                    >
                                        <flux:icon.lock-closed variant="mini" class="size-4 text-muted" />
                                        <span>{{ __('Ubah Password') }}</span>
                                    </a>
                                @endif

                                @if(! $pelanggan->no_hp)
                                    <a
                                        href="{{ route('customer.phone.edit') }}"
                                        class="flex items-center gap-2.5 rounded-xl bg-warning-soft/70 px-3 py-2 text-xs font-semibold text-warning transition hover:bg-warning-soft"
                                        data-test="customer-complete-phone-link"
                                        role="menuitem"
                                    >
                                        <flux:icon.exclamation-circle class="size-4 shrink-0" />
                                        <span>{{ __('Lengkapi No. HP') }}</span>
                                    </a>
                                @endif
                            </div>

                            <div class="border-t border-line/70 pt-1.5">
                                <form method="POST" action="{{ route('customer.logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium text-danger transition hover:bg-danger-soft/70 cursor-pointer"
                                        data-test="customer-logout-button"
                                        role="menuitem"
                                    >
                                        <flux:icon.arrow-right-start-on-rectangle variant="mini" class="size-4" />
                                        <span>{{ __('Keluar') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @elseif(Auth::guard('web')->check())
                <a
                    href="{{ route('dashboard') }}"
                    class="whitespace-nowrap rounded-full bg-surface-low px-4 py-2 text-sm font-semibold text-primary hover:bg-primary-soft"
                >
                    {{ __('Dasbor Staf') }}
                </a>
            @else
                <a
                    href="{{ route('customer.login') }}"
                    class="whitespace-nowrap rounded-full border border-white/90 bg-white/85 px-4 py-2 text-sm font-semibold text-deep shadow-2xs transition hover:bg-white"
                    data-test="customer-login-link"
                >
                    {{ __('Masuk / Daftar') }}
                </a>
            @endif
        </div>

        <!-- Mobile Menu Toggle Button -->
        <div class="flex md:hidden items-center gap-2">
            @if(Auth::guard('pelanggan')->check())
                <livewire:notifikasi guard="pelanggan" :key="'notifikasi-pelanggan-mobile'" />
            @endif
            <button
                type="button"
                id="mobile-menu-toggle-btn"
                class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-xl text-deep transition hover:bg-primary-soft/60 hover:text-primary focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary"
                aria-label="{{ __('Buka menu') }}"
                aria-expanded="false"
            >
                <svg id="mobile-menu-icon-open" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg id="mobile-menu-icon-close" class="size-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Dropdown Menu (gaya kartu mobile app yang rapi) -->
    <div id="mobile-dropdown-menu" class="mobile-menu-panel hidden mx-auto mt-2 max-h-[calc(100dvh-5.5rem)] max-w-7xl overflow-y-auto rounded-2xl border border-white/90 bg-white/95 p-4 shadow-xl shadow-deep/10 backdrop-blur-xl md:hidden space-y-2">
        @if($pelangganMobile = Auth::guard('pelanggan')->user())
            <div class="mb-3 flex items-center gap-3 rounded-xl bg-surface p-3 border border-line/70">
                @if($pelangganMobile->googleAvatarUrl())
                    <img
                        src="{{ $pelangganMobile->googleAvatarUrl() }}"
                        alt="{{ $pelangganMobile->nama }}"
                        class="size-10 shrink-0 rounded-full object-cover ring-2 ring-primary/25"
                        referrerpolicy="no-referrer"
                    >
                @else
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-white font-bold text-sm ring-2 ring-primary/25">
                        {{ $pelangganMobile->avatarInitial() }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-deep">{{ $pelangganMobile->nama }}</p>
                    <p class="truncate text-xs text-muted">{{ $pelangganMobile->email ?? $pelangganMobile->no_hp ?? __('Pelanggan Auflow') }}</p>
                </div>
            </div>
        @endif

        <a
            href="{{ route('home') }}#hero"
            data-nav-section="hero"
            data-nav-mobile
            aria-current="page"
            class="block rounded-xl border-b-2 border-primary bg-primary-soft/40 px-3 py-2.5 text-sm font-semibold text-primary transition-colors duration-150"
        >
            {{ __('Beranda') }}
        </a>
        <a
            href="{{ route('home') }}#harga"
            data-nav-section="harga"
            data-nav-mobile
            class="block rounded-xl border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-low hover:text-primary"
        >
            {{ __('Layanan & Harga') }}
        </a>
        <a
            href="{{ route('home') }}#cara-pesan"
            data-nav-section="cara-pesan"
            data-nav-mobile
            class="block rounded-xl border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-low hover:text-primary"
        >
            {{ __('Cara Pesan') }}
        </a>
        <a
            href="{{ route('home') }}#lokasi-cabang"
            data-nav-section="lokasi-cabang"
            data-nav-mobile
            class="block rounded-xl border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-surface-low hover:text-primary"
        >
            {{ __('Lokasi Cabang') }}
        </a>
        @if ($resolvedWhatsappUrl)
            <a
                href="{{ $resolvedWhatsappUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="block rounded-xl px-3 py-2.5 text-sm font-medium text-success hover:bg-success-soft/50"
            >
                {{ __('Bantuan WhatsApp') }}
            </a>
        @endif

        <div class="pt-3 border-t border-line/80 flex flex-col gap-2">
            <a
                href="{{ route('pelanggan.pesan') }}"
                class="w-full text-center rounded-xl bg-primary py-2.5 text-sm font-semibold text-white shadow-xs"
            >
                {{ __('Pesan Air Galon') }}
            </a>
            @if($pelangganMobile)
                <a
                    href="{{ route('pelanggan.riwayat') }}"
                    class="w-full text-center rounded-xl border border-line bg-white py-2.5 text-sm font-semibold text-ink shadow-2xs hover:bg-surface-low transition"
                    data-test="customer-riwayat-link-mobile"
                >
                    {{ __('Pesanan Saya') }}
                </a>
                @if($pelangganMobile->hasPassword())
                    <a
                        href="{{ route('pelanggan.password.edit') }}"
                        class="w-full text-center rounded-xl border border-line bg-white py-2.5 text-sm font-semibold text-ink shadow-2xs hover:bg-surface-low transition"
                        data-test="customer-password-link-mobile"
                    >
                        {{ __('Ubah Password') }}
                    </a>
                @endif
                @if(! $pelangganMobile->no_hp)
                    <a
                        href="{{ route('customer.phone.edit') }}"
                        class="w-full text-center rounded-xl bg-warning-soft py-2.5 text-xs font-semibold text-warning"
                    >
                        {{ __('Lengkapi No. HP') }}
                    </a>
                @endif
                <form method="POST" action="{{ route('customer.logout') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full rounded-xl bg-danger-soft/70 py-2.5 text-sm font-semibold text-danger hover:bg-danger-soft">
                        {{ __('Keluar') }}
                    </button>
                </form>
            @elseif(Auth::guard('web')->check())
                <a href="{{ route('dashboard') }}" class="w-full text-center rounded-xl bg-surface-low py-2.5 text-sm font-semibold text-primary">
                    {{ __('Dasbor Staf') }}
                </a>
            @else
                <a href="{{ route('customer.login') }}" class="w-full text-center rounded-xl border border-line py-2.5 text-sm font-semibold text-ink">
                    {{ __('Masuk / Daftar') }}
                </a>
            @endif
        </div>
    </div>
</header>

<script>
    (function () {
        function initNavbarActiveState() {
            const sections = ['hero', 'harga', 'cara-pesan', 'lokasi-cabang'];
            const sectionEls = sections
                .map(function (id) { return document.getElementById(id); })
                .filter(Boolean);

            const navLinks = document.querySelectorAll('[data-nav-section]');

            // Handle mobile menu toggle button
            const mobileToggleBtn = document.getElementById('mobile-menu-toggle-btn');
            const mobileMenu = document.getElementById('mobile-dropdown-menu');
            const openIcon = document.getElementById('mobile-menu-icon-open');
            const closeIcon = document.getElementById('mobile-menu-icon-close');

            if (mobileToggleBtn && mobileMenu) {
                mobileToggleBtn.addEventListener('click', function () {
                    const isHidden = mobileMenu.classList.toggle('hidden');
                    mobileToggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                    if (openIcon && closeIcon) {
                        if (isHidden) {
                            openIcon.classList.remove('hidden');
                            closeIcon.classList.add('hidden');
                        } else {
                            openIcon.classList.add('hidden');
                            closeIcon.classList.remove('hidden');
                        }
                    }
                });
            }

            // Jika dipanggil di halaman selain landing page (tanpa seksi-seksi di atas),
            // nonaktifkan active state agar aman dan tidak menimbulkan error.
            if (sectionEls.length === 0) {
                navLinks.forEach(function (link) {
                    link.removeAttribute('aria-current');
                    link.classList.remove('text-primary', 'font-semibold', 'border-primary', 'glass-nav-pill-active');
                    const isMobile = link.hasAttribute('data-nav-mobile');
                    link.classList.add(isMobile ? 'text-ink' : 'text-muted', 'font-medium', 'border-transparent');
                });
                return;
            }

            let activeSection = null;
            let isClickScrolling = false;
            let scrollLockTimeout = null;

            const isFloatingNav = Boolean(document.getElementById('customer-navbar')?.hasAttribute('data-floating-nav'));

            function setActiveSection(id) {
                if (!id || activeSection === id) return;
                activeSection = id;

                navLinks.forEach(function (link) {
                    const isMatch = link.getAttribute('data-nav-section') === id;
                    const isMobile = link.hasAttribute('data-nav-mobile');

                    if (isFloatingNav && !isMobile) {
                        if (isMatch) {
                            link.setAttribute('aria-current', 'page');
                            link.classList.remove('text-muted', 'font-medium', 'hover:bg-white/60', 'hover:text-primary');
                            link.classList.add('glass-nav-pill-active', 'font-semibold');
                        } else {
                            link.removeAttribute('aria-current');
                            link.classList.remove('glass-nav-pill-active', 'font-semibold');
                            link.classList.add('text-muted', 'font-medium', 'hover:bg-white/60', 'hover:text-primary');
                        }
                        return;
                    }

                    if (isMatch) {
                        link.setAttribute('aria-current', 'page');
                        link.classList.remove('text-muted', 'text-ink', 'font-medium', 'border-transparent');
                        link.classList.add('text-primary', 'font-semibold', 'border-primary');
                    } else {
                        link.removeAttribute('aria-current');
                        link.classList.remove('text-primary', 'font-semibold', 'border-primary');
                        link.classList.add(isMobile ? 'text-ink' : 'text-muted', 'font-medium', 'border-transparent');
                    }
                });
            }

            // Inisialisasi: periksa apakah ada hash di URL
            const initialHash = window.location.hash.replace('#', '');
            if (initialHash && sections.includes(initialHash)) {
                setActiveSection(initialHash);
            } else {
                setActiveSection('hero');
            }

            // Event klik pada tautan navigasi: kunci state aktif saat smooth-scroll
            navLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-nav-section');
                    if (!targetId) return;

                    setActiveSection(targetId);
                    isClickScrolling = true;

                    if (scrollLockTimeout) {
                        clearTimeout(scrollLockTimeout);
                    }

                    function unlockScroll() {
                        isClickScrolling = false;
                        window.removeEventListener('scrollend', unlockScroll);
                    }

                    window.addEventListener('scrollend', unlockScroll, { once: true });
                    scrollLockTimeout = setTimeout(unlockScroll, 1200);

                    // Tutup menu mobile jika sedang terbuka
                    if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                        mobileMenu.classList.add('hidden');
                        if (mobileToggleBtn) mobileToggleBtn.setAttribute('aria-expanded', 'false');
                        if (openIcon) openIcon.classList.remove('hidden');
                        if (closeIcon) closeIcon.classList.add('hidden');
                    }
                });
            });

            // IntersectionObserver untuk scroll-spy otomatis
            const ratios = {};
            const observer = new IntersectionObserver(function (entries) {
                if (isClickScrolling) return;

                entries.forEach(function (entry) {
                    ratios[entry.target.id] = entry.isIntersecting ? entry.intersectionRatio : 0;
                });

                // Posisi paling atas: selalu aktifkan hero
                if (window.scrollY < 120) {
                    setActiveSection('hero');
                    return;
                }

                // Posisi paling bawah halaman: aktifkan lokasi-cabang
                const isBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 60);
                if (isBottom && document.getElementById('lokasi-cabang')) {
                    setActiveSection('lokasi-cabang');
                    return;
                }

                // Pilih seksi dengan rasio tampilan terbesar
                let maxRatio = 0;
                let dominantId = null;
                sections.forEach(function (id) {
                    const r = ratios[id] || 0;
                    if (r > maxRatio) {
                        maxRatio = r;
                        dominantId = id;
                    }
                });

                if (dominantId && maxRatio > 0.05) {
                    setActiveSection(dominantId);
                }
            }, {
                root: null,
                rootMargin: '-70px 0px -40% 0px',
                threshold: [0, 0.1, 0.25, 0.5, 0.75, 1.0]
            });

            sectionEls.forEach(function (el) {
                observer.observe(el);
            });

            // Efek glass lebih solid & shadow lembut saat navbar floating di-scroll
            const headerEl = document.getElementById('customer-navbar');
            const innerEl = document.getElementById('customer-navbar-inner');
            if (headerEl && headerEl.hasAttribute('data-floating-nav') && innerEl) {
                const syncScrollGlass = function () {
                    innerEl.classList.toggle('is-scrolled', window.scrollY > 24);
                };
                syncScrollGlass();
                window.addEventListener('scroll', syncScrollGlass, { passive: true });
            }

            // Pantau perubahan hash via navigasi back/forward peramban
            window.addEventListener('hashchange', function () {
                const h = window.location.hash.replace('#', '');
                if (h && sections.includes(h)) {
                    setActiveSection(h);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initNavbarActiveState);
        } else {
            initNavbarActiveState();
        }
    })();
</script>
