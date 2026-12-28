<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <title>{{ __('Masuk / Daftar Pelanggan') }} - {{ config('app.name', 'Auflow') }}</title>
    </head>
    <body class="landing-canvas min-h-screen overflow-x-clip font-sans text-ink antialiased selection:bg-primary-soft selection:text-primary">
        <div class="relative flex min-h-screen flex-col justify-between">
            <div class="pointer-events-none fixed -top-28 -left-24 size-[26rem] rounded-full bg-brand-bright/22 blur-[95px] landing-orb-a -z-10" aria-hidden="true"></div>
            <div class="pointer-events-none fixed -right-24 top-20 size-[22rem] rounded-full bg-primary-soft/65 blur-[100px] landing-orb-b -z-10" aria-hidden="true"></div>
            <div class="pointer-events-none hidden lg:block fixed bottom-16 left-10 -z-10" aria-hidden="true">
                <div class="water-orb size-16 opacity-80"></div>
            </div>

            <header class="sticky top-4 z-50 w-full px-3 sm:px-6 lg:px-8">
                <div class="glass-nav-panel mx-auto flex max-w-5xl items-center justify-between rounded-2xl px-4 py-2.5 sm:px-5">
                    <x-app-logo :href="route('home')" class="shrink-0" />
                    <a
                        href="{{ route('home') }}"
                        class="shrink-0 whitespace-nowrap rounded-full bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-primary shadow-2xs transition hover:bg-white sm:px-4 sm:text-sm"
                    >
                        &larr; {{ __('Kembali ke Beranda') }}
                    </a>
                </div>
            </header>

            <main class="flex flex-1 items-center justify-center p-4 py-8 sm:p-6 md:p-10">
                <div
                    x-data="{ tab: '{{ $errors->has('name') || old('is_register') ? 'register' : 'login' }}', submitting: false }"
                    class="glass-card hero-reveal flex w-full max-w-5xl flex-col overflow-hidden rounded-[2rem] md:flex-row"
                >
                    <!-- Panel Info Depot (Kiri di desktop, di bawah form pada HP) -->
                    <div class="order-2 flex w-full flex-col justify-between gap-6 border-t border-white/80 bg-gradient-to-b from-surface-low/80 to-white/60 p-6 md:order-1 md:w-5/12 md:border-t-0 md:border-r md:p-8">
                        <div class="flex flex-col gap-5">
                            <div class="flex items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-sm shadow-primary/25">
                                    <x-app-logo-icon class="size-5" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-extrabold tracking-tight text-deep">CV. Aufa Depot</h3>
                                    <p class="text-xs text-muted">Sentra Air Minum Higienis</p>
                                </div>
                            </div>

                            {{-- Foto Depot Asli --}}
                            <div class="relative overflow-hidden rounded-2xl border border-white/90 bg-white p-1.5 shadow-sm">
                                <div class="relative overflow-hidden rounded-xl">
                                    <img
                                        src="{{ asset('images/depot-refill.jpg') }}"
                                        alt="Depot Air Minum CV. Aufa"
                                        class="h-44 w-full object-cover md:h-48"
                                        loading="eager"
                                    />
                                    <div class="absolute inset-0 bg-gradient-to-t from-[#052A36]/75 via-[#07566A]/15 to-transparent"></div>
                                    <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-deep shadow-xs">
                                            <span class="size-1.5 rounded-full bg-success"></span>
                                            <span>{{ __('Sentra Air Minum Higienis') }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col gap-3">
                                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-primary">{{ __('Kemudahan Akun Auflow') }}</p>

                                <div class="flex items-start gap-3 rounded-xl border border-white/80 bg-white/75 p-3">
                                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-[11px] font-extrabold text-primary">
                                        COD
                                    </div>
                                    <div class="text-xs leading-relaxed text-muted">
                                        <strong class="block text-xs font-bold text-deep">{{ __('Pesan Antar COD (Rp7.000)') }}</strong>
                                        {{ __('Kurir resmi CV. Aufa mengantar langsung ke pintu Anda, bayar saat galon tiba.') }}
                                    </div>
                                </div>

                                <div class="flex items-start gap-3 rounded-xl border border-white/80 bg-white/75 p-3">
                                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-primary">
                                        <flux:icon.check-circle variant="mini" class="size-4" />
                                    </div>
                                    <div class="text-xs leading-relaxed text-muted">
                                        <strong class="block text-xs font-bold text-deep">{{ __('Kualitas Air Terjamin') }}</strong>
                                        {{ __('Diproses dengan standar higienis ketat untuk kesegaran air keluarga Anda.') }}
                                    </div>
                                </div>

                                <div class="flex items-start gap-3 rounded-xl border border-white/80 bg-white/75 p-3">
                                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-primary">
                                        <flux:icon.map-pin variant="mini" class="size-4" />
                                    </div>
                                    <div class="text-xs leading-relaxed text-muted">
                                        <strong class="block text-xs font-bold text-deep">{{ __('Jaringan Depot Terdekat') }}</strong>
                                        {{ __('Diproses cepat oleh cabang terdekat di wilayah Kota Padang.') }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-primary/15 bg-white/85 p-3.5 text-xs leading-relaxed text-muted">
                            <p class="flex items-start gap-2.5">
                                <flux:icon.shield-check variant="mini" class="mt-0.5 size-4 shrink-0 text-primary" />
                                <span>{{ __('Data nomor WhatsApp Anda aman & hanya dipakai untuk koordinasi pengantaran resmi depot.') }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Panel Formulir (Kanan di desktop, pertama di HP) -->
                    <div class="order-1 flex w-full flex-col justify-center bg-white/90 p-6 sm:p-8 md:order-2 md:w-7/12 md:p-10">
                        <div class="mb-6 flex flex-col gap-1.5">
                            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-primary-soft/80 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-primary">
                                <span class="size-1.5 rounded-full bg-primary"></span>
                                {{ __('Portal Pelanggan Resmi') }}
                            </span>
                            <flux:heading size="xl" level="1" class="mt-1 text-2xl font-extrabold tracking-tight text-deep! sm:text-3xl">{{ __('Selamat Datang di Auflow') }}</flux:heading>
                            <flux:text class="text-sm text-muted!">{{ __('Akses pemesanan air minum isi ulang CV. Aufa.') }}</flux:text>
                        </div>

                        <!-- Tab Navigasi Masuk / Daftar -->
                        <div class="glass-nav-group mb-5 grid grid-cols-2 gap-1 rounded-full p-1">
                            <button
                                type="button"
                                x-on:click="tab = 'login'"
                                class="cursor-pointer rounded-full py-2.5 text-sm font-semibold transition-all duration-200"
                                x-bind:class="tab === 'login' ? 'glass-nav-pill-active' : 'text-muted hover:text-primary'"
                            >
                                {{ __('Masuk Akun') }}
                            </button>
                            <button
                                type="button"
                                x-on:click="tab = 'register'"
                                class="cursor-pointer rounded-full py-2.5 text-sm font-semibold transition-all duration-200"
                                x-bind:class="tab === 'register' ? 'glass-nav-pill-active' : 'text-muted hover:text-primary'"
                            >
                                {{ __('Daftar Baru') }}
                            </button>
                        </div>

                        <!-- Tombol Masuk dengan Google -->
                        <a
                            href="{{ route('auth.google.redirect') }}"
                            class="flex w-full items-center justify-center gap-3 rounded-xl border border-line bg-white px-4 py-3 text-sm font-semibold text-ink shadow-2xs transition hover:border-primary/40 hover:bg-surface"
                            data-test="google-login-button"
                        >
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                            </svg>
                            <span>{{ __('Masuk dengan Google') }}</span>
                        </a>

                        <div class="my-5 flex items-center gap-3">
                            <div class="h-px flex-1 bg-line"></div>
                            <span class="shrink-0 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ __('Atau nomor WhatsApp / HP') }}</span>
                            <div class="h-px flex-1 bg-line"></div>
                        </div>

                        <!-- Form Masuk -->
                        <div x-show="tab === 'login'" x-cloak>
                            <form
                                method="POST"
                                action="{{ route('customer.login.store') }}"
                                class="flex flex-col gap-4"
                                x-on:submit="submitting = true"
                            >
                                @csrf

                                <div>
                                    <flux:input
                                        name="phone"
                                        :label="__('Nomor WhatsApp / HP Aktif')"
                                        :value="old('phone')"
                                        type="tel"
                                        required
                                        autofocus
                                        placeholder="812-3456-7890"
                                    >
                                        <x-slot name="leading">
                                            <span class="text-sm font-semibold text-muted">+62</span>
                                        </x-slot>
                                    </flux:input>
                                    <p class="mt-1.5 text-xs text-muted">{{ __('Masukkan nomor WhatsApp yang Anda gunakan untuk pemesanan galon.') }}</p>
                                </div>

                                <flux:input
                                    name="password"
                                    :label="__('Kata Sandi')"
                                    type="password"
                                    required
                                    placeholder="Masukkan kata sandi akun"
                                    viewable
                                />

                                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <flux:checkbox name="remember" :label="__('Ingat saya di perangkat ini')" :checked="old('remember')" />
                                    <a
                                        href="{{ $whatsappUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-xs font-semibold text-primary hover:underline"
                                        data-test="lupa-password-wa-link"
                                    >
                                        {{ __('Lupa Kata Sandi? Bantuan Admin') }}
                                    </a>
                                </div>

                                <p class="rounded-xl border border-line/80 bg-surface/70 px-3.5 py-2.5 text-[11px] leading-relaxed text-muted">
                                    {{ __('Lupa kata sandi akun nomor HP? Hubungi admin/kasir depot lewat tautan WhatsApp di atas untuk verifikasi identitas dan mendapatkan kata sandi sementara.') }}
                                </p>

                                <flux:button
                                    variant="primary"
                                    type="submit"
                                    class="w-full rounded-xl! py-3! font-bold! shadow-sm"
                                    data-test="customer-login-submit"
                                    x-bind:disabled="submitting"
                                >
                                    <span x-show="! submitting">{{ __('Masuk ke Akun Auflow') }} &rarr;</span>
                                    <span x-show="submitting" x-cloak>{{ __('Memproses…') }}</span>
                                </flux:button>
                            </form>
                        </div>

                        <!-- Form Daftar Baru -->
                        <div x-show="tab === 'register'" x-cloak>
                            <form
                                method="POST"
                                action="{{ route('customer.register') }}"
                                class="flex flex-col gap-4"
                                x-on:submit="submitting = true"
                            >
                                @csrf
                                <input type="hidden" name="is_register" value="1">

                                <flux:input
                                    name="name"
                                    :label="__('Nama Lengkap')"
                                    :value="old('name')"
                                    type="text"
                                    required
                                    placeholder="Nama Anda"
                                />

                                <div>
                                    <flux:input
                                        name="phone"
                                        :label="__('Nomor WhatsApp / HP Aktif')"
                                        :value="old('phone')"
                                        type="tel"
                                        required
                                        placeholder="812-3456-7890"
                                    >
                                        <x-slot name="leading">
                                            <span class="text-sm font-semibold text-muted">+62</span>
                                        </x-slot>
                                    </flux:input>
                                    <p class="mt-1.5 text-xs text-muted">{{ __('Digunakan kurir untuk konfirmasi dan pengantaran galon.') }}</p>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <flux:input
                                        name="password"
                                        :label="__('Kata Sandi')"
                                        type="password"
                                        required
                                        placeholder="Minimal 8 karakter"
                                        viewable
                                    />

                                    <flux:input
                                        name="password_confirmation"
                                        :label="__('Konfirmasi Kata Sandi')"
                                        type="password"
                                        required
                                        placeholder="Ulangi kata sandi"
                                        viewable
                                    />
                                </div>

                                <flux:button
                                    variant="primary"
                                    type="submit"
                                    class="w-full rounded-xl! py-3! font-bold! shadow-sm"
                                    data-test="customer-register-submit"
                                    x-bind:disabled="submitting"
                                >
                                    <span x-show="! submitting">{{ __('Daftar Akun Baru') }} &rarr;</span>
                                    <span x-show="submitting" x-cloak>{{ __('Mendaftarkan…') }}</span>
                                </flux:button>
                            </form>
                        </div>

                        <!-- Footer Badges -->
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-line/80 pt-4 text-xs text-muted">
                            <span class="flex items-center gap-1.5">
                                <flux:icon.check class="size-3.5 text-success" />
                                {{ __('Bebas Biaya Registrasi') }}
                            </span>
                            <span class="flex items-center gap-1.5">
                                <flux:icon.lock-closed class="size-3.5 text-muted" />
                                {{ __('Privasi Terlindungi') }}
                            </span>
                            <span class="flex items-center gap-1.5">
                                <flux:icon.user-group class="size-3.5 text-primary" />
                                {{ __('Layanan Pelanggan Aktif') }}
                            </span>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="footer-deep-teal w-full py-5 text-center text-xs text-white/75">
                &copy; {{ date('Y') }} {{ config('app.name', 'Auflow') }} &middot; CV. Aufa
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
