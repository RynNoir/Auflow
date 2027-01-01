<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <title>{{ __('Masuk / Daftar Pelanggan') }} - {{ config('app.name', 'Auflow') }}</title>
    </head>
    <body class="auth-page-bg relative isolate min-h-screen overflow-x-clip font-sans text-landing-ink antialiased selection:bg-landing-glow selection:text-landing-primary-strong">
        {{-- Ambient Background: soft cyan/aqua/teal gradient + radial lighting + glass bubbles + abstract wave lines --}}
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="auth-page-ripple absolute inset-0"></div>

            {{-- Floating Glass Water Bubbles (bervariasi, opacity lembut) --}}
            <div class="auth-bg-bubble top-[10%] left-[4%] size-16 opacity-60 sm:size-20" style="animation-delay: -1.2s; animation-duration: 12s;"></div>
            <div class="auth-bg-bubble top-[42%] left-[2%] hidden size-10 opacity-45 md:block" style="animation-delay: -5.4s; animation-duration: 15s;"></div>
            <div class="auth-bg-bubble bottom-[14%] left-[9%] size-24 opacity-42 sm:size-28" style="animation-delay: -3.2s; animation-duration: 16s;"></div>
            <div class="auth-bg-bubble top-[16%] right-[5%] size-14 opacity-55 sm:size-16" style="animation-delay: -2.6s; animation-duration: 13s;"></div>
            <div class="auth-bg-bubble top-[54%] right-[3%] hidden size-12 opacity-40 lg:block" style="animation-delay: -7.1s; animation-duration: 14s;"></div>
            <div class="auth-bg-bubble bottom-[10%] right-[8%] size-20 opacity-45 sm:size-24" style="animation-delay: -4.8s; animation-duration: 17s;"></div>

            {{-- Abstract Water Wave / Flowing Lines sangat tipis di bagian bawah --}}
            <svg
                class="absolute inset-x-0 bottom-0 h-44 w-full opacity-55 sm:h-56"
                viewBox="0 0 1440 240"
                fill="none"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <defs>
                    <linearGradient id="auflow-wave-fill" x1="0" y1="0" x2="1440" y2="240" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-glow)" stop-opacity="0.32" />
                        <stop offset="50%" stop-color="white" stop-opacity="0.22" />
                        <stop offset="100%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.12" />
                    </linearGradient>
                    <linearGradient id="auflow-wave-stroke-1" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.06" />
                        <stop offset="35%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.22" />
                        <stop offset="70%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.18" />
                        <stop offset="100%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.05" />
                    </linearGradient>
                    <linearGradient id="auflow-wave-stroke-2" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.04" />
                        <stop offset="50%" stop-color="white" stop-opacity="0.65" />
                        <stop offset="100%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.12" />
                    </linearGradient>
                </defs>
                <path
                    d="M0 142 C240 96, 420 194, 720 148 C1020 102, 1220 176, 1440 124 L1440 240 L0 240 Z"
                    fill="url(#auflow-wave-fill)"
                />
                <path
                    d="M0 142 C240 96, 420 194, 720 148 C1020 102, 1220 176, 1440 124"
                    stroke="url(#auflow-wave-stroke-1)"
                    stroke-width="1.25"
                />
                <path
                    d="M0 174 C300 126, 520 212, 820 162 C1100 116, 1280 184, 1440 150"
                    stroke="url(#auflow-wave-stroke-2)"
                    stroke-width="1.15"
                />
            </svg>
        </div>

        <div class="relative flex min-h-screen flex-col justify-between">
            {{-- Header ringkas dengan logo asli AUFLOW di kiri --}}
            <header class="w-full px-4 pt-5 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-[980px] items-center justify-between">
                    <x-app-logo :href="route('home')" class="shrink-0" />
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-landing-primary/15 bg-white/80 px-4 py-2 text-xs font-semibold text-landing-primary-strong shadow-2xs backdrop-blur-xs transition hover:border-landing-primary/35 hover:bg-white sm:text-sm"
                    >
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>{{ __('Kembali ke Beranda') }}</span>
                    </a>
                </div>
            </header>

            {{-- Main Split-Screen Sliding Authentication Card --}}
            <main class="flex flex-1 items-center justify-center px-4 py-7 sm:px-6 md:py-9">
                <div
                    x-data="{
                        mode: '{{ $errors->has('name') || old('is_register') ? 'register' : 'login' }}',
                        submittingLogin: false,
                        submittingRegister: false,
                        switchMode(target) {
                            this.mode = target;
                        }
                    }"
                    x-bind:class="{ 'is-register': mode === 'register' }"
                    class="auth-slider hero-reveal w-full max-w-[980px] rounded-[28px] md:rounded-[32px]"
                >
                    {{-- Mobile Tab Switcher (< md) --}}
                    <div class="p-4 pb-0 md:hidden">
                        <div class="grid grid-cols-2 gap-1 rounded-full bg-landing-mist p-1">
                            <button
                                type="button"
                                x-on:click="switchMode('login')"
                                class="cursor-pointer rounded-full py-2.5 text-sm font-semibold transition"
                                x-bind:class="mode === 'login' ? 'bg-white text-landing-primary-strong shadow-xs' : 'text-landing-muted'"
                            >
                                {{ __('Masuk') }}
                            </button>
                            <button
                                type="button"
                                x-on:click="switchMode('register')"
                                class="cursor-pointer rounded-full py-2.5 text-sm font-semibold transition"
                                x-bind:class="mode === 'register' ? 'bg-white text-landing-primary-strong shadow-xs' : 'text-landing-muted'"
                            >
                                {{ __('Daftar') }}
                            </button>
                        </div>
                    </div>

                    {{-- ==================== PANEL BRANDING AUFLOW (KIRI di Login, geser ke KANAN di Register) ==================== --}}
                    <aside class="auth-overlay-container hidden md:block" aria-label="Branding AUFLOW">
                        <div class="auth-overlay-inner auth-overlay-bg flex flex-col justify-between p-10 text-white lg:p-12">
                            <span class="sr-only">{{ __('Portal Pelanggan Resmi') }}</span>

                            {{-- Bubble dekoratif transparan opacity rendah --}}
                            <div class="auth-bubble pointer-events-none absolute -top-10 -right-10 size-40 opacity-35" style="animation-delay: -1.5s;" aria-hidden="true"></div>
                            <div class="auth-bubble pointer-events-none absolute bottom-10 -left-8 size-28 opacity-28" style="animation-delay: -4s;" aria-hidden="true"></div>

                            {{-- Logo asli AUFLOW & nama CV. AUFA di bagian atas --}}
                            <div class="relative z-10 flex items-center gap-3">
                                <img
                                    src="{{ asset('images/logo_auflow.png') }}"
                                    alt="Logo AUFLOW"
                                    class="size-10 shrink-0 object-contain drop-shadow-[0_1px_6px_rgba(255,255,255,0.55)]"
                                />
                                <div class="leading-tight">
                                    <div class="text-base font-extrabold tracking-tight text-white">AUFLOW</div>
                                    <div class="text-[11px] font-medium tracking-wider text-landing-glow uppercase">CV. Aufa</div>
                                </div>
                            </div>

                            {{-- Konten utama minimalis dengan logo huruf_auflow (transparan tanpa background putih) --}}
                            <div class="auth-brand-content relative z-10 my-auto flex flex-col items-center text-center">
                                <img
                                    src="{{ asset('images/huruf_auflow.png') }}"
                                    alt="AUFLOW"
                                    class="mb-5 h-24 w-auto object-contain drop-shadow-[0_2px_10px_rgba(255,255,255,0.65)]"
                                />

                                <h2 class="text-2xl font-bold leading-tight tracking-tight text-white lg:text-3xl">
                                    Welcome to AUFLOW!
                                </h2>
                                <p class="mt-3 max-w-[260px] text-sm leading-relaxed text-white/88">
                                    Nikmati kemudahan pemesanan air galon dengan layanan resmi CV. Aufa.
                                </p>

                                <button
                                    type="button"
                                    x-show="mode === 'login'"
                                    x-on:click="switchMode('register')"
                                    class="mt-8 cursor-pointer rounded-full border border-white/80 bg-transparent px-8 py-2.5 text-sm font-semibold text-white transition duration-200 hover:bg-white hover:text-landing-primary-strong"
                                >
                                    Daftar Akun
                                </button>
                                <button
                                    type="button"
                                    x-show="mode === 'register'"
                                    x-cloak
                                    x-on:click="switchMode('login')"
                                    class="mt-8 cursor-pointer rounded-full border border-white/80 bg-transparent px-8 py-2.5 text-sm font-semibold text-white transition duration-200 hover:bg-white hover:text-landing-primary-strong"
                                >
                                    Masuk
                                </button>
                            </div>

                            <div class="h-10" aria-hidden="true"></div>
                        </div>
                    </aside>

                    {{-- ==================== PANEL FORM REGISTER (KIRI saat mode Register) ==================== --}}
                    <section
                        class="auth-form-panel auth-sign-up min-w-0 flex flex-col justify-center p-5 sm:p-9 md:px-11 md:py-10"
                        x-bind:class="mode === 'register' ? 'block' : 'hidden md:flex'"
                        aria-label="Form Daftar Akun"
                    >
                        <div class="mx-auto w-full max-w-[380px]">
                            <div class="mb-5">
                                <h2 class="text-2xl font-bold tracking-tight text-landing-ink sm:text-[1.7rem]">
                                    {{ __('Buat Akun AUFLOW') }}
                                </h2>
                                <p class="mt-1.5 text-sm leading-relaxed text-landing-muted">
                                    {{ __('Daftar sekarang dan nikmati kemudahan layanan pemesanan air galon.') }}
                                </p>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('customer.register') }}"
                                class="flex flex-col gap-3.5"
                                x-on:submit="submittingRegister = true"
                            >
                                @csrf
                                <input type="hidden" name="is_register" value="1">

                                <flux:input
                                    name="name"
                                    :label="__('Nama Lengkap')"
                                    :value="old('name')"
                                    type="text"
                                    required
                                    autocomplete="name"
                                    placeholder="Nama lengkap Anda"
                                />

                                <div>
                                    <flux:input
                                        name="phone"
                                        :label="__('Nomor WhatsApp / HP')"
                                        :value="old('is_register') ? old('phone') : ''"
                                        type="tel"
                                        required
                                        autocomplete="tel"
                                        placeholder="812-3456-7890"
                                    >
                                        <x-slot name="leading">
                                            <span class="text-sm font-semibold text-landing-muted">+62</span>
                                        </x-slot>
                                    </flux:input>
                                    <p class="mt-1 text-[11px] text-landing-muted">{{ __('Digunakan kurir resmi CV. Aufa untuk koordinasi pengantaran.') }}</p>
                                </div>

                                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                    <flux:input
                                        name="password"
                                        :label="__('Kata Sandi')"
                                        type="password"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Min. 8 karakter"
                                        viewable
                                    />

                                    <flux:input
                                        name="password_confirmation"
                                        :label="__('Konfirmasi Kata Sandi')"
                                        type="password"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi"
                                        viewable
                                    />
                                </div>

                                <button
                                    type="submit"
                                    data-test="customer-register-submit"
                                    x-bind:disabled="submittingRegister"
                                    class="auth-btn-primary mt-1.5 flex h-12 w-full cursor-pointer items-center justify-center rounded-xl px-5 text-sm font-semibold focus:outline-hidden focus:ring-2 focus:ring-landing-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                                >
                                    <span x-show="! submittingRegister">{{ __('Daftar Akun') }}</span>
                                    <span x-show="submittingRegister" x-cloak>{{ __('Mendaftarkan…') }}</span>
                                </button>
                            </form>

                            <div class="my-4 flex items-center gap-3">
                                <div class="h-px flex-1 bg-landing-line"></div>
                                <span class="shrink-0 text-[11px] font-medium text-landing-muted">{{ __('atau') }}</span>
                                <div class="h-px flex-1 bg-landing-line"></div>
                            </div>

                            <a
                                href="{{ route('auth.google.redirect') }}"
                                class="flex h-11 w-full items-center justify-center gap-2.5 rounded-xl border border-landing-line bg-white px-4 text-sm font-semibold text-landing-ink transition hover:border-landing-primary/45 hover:bg-landing-mist/60"
                            >
                                <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                                <span>{{ __('Lanjutkan dengan Google') }}</span>
                            </a>

                            <p class="mt-5 text-center text-xs text-landing-muted">
                                {{ __('Sudah punya akun?') }}
                                <button
                                    type="button"
                                    x-on:click="switchMode('login')"
                                    class="cursor-pointer font-semibold text-landing-primary transition hover:text-landing-primary-strong hover:underline"
                                >
                                    {{ __('Masuk') }}
                                </button>
                            </p>
                        </div>
                    </section>

                    {{-- ==================== PANEL FORM LOGIN (KANAN saat mode Login) ==================== --}}
                    <section
                        class="auth-form-panel auth-sign-in min-w-0 flex flex-col justify-center p-5 sm:p-9 md:px-11 md:py-10"
                        x-bind:class="mode === 'login' ? 'block' : 'hidden md:flex'"
                        aria-label="Form Masuk Akun"
                    >
                        <div class="mx-auto w-full max-w-[380px]">
                            <div class="mb-6">
                                <h1 class="text-2xl font-bold tracking-tight text-landing-ink sm:text-[1.7rem]">
                                    {{ __('Selamat Datang Kembali!') }}
                                </h1>
                                <p class="mt-1.5 text-sm leading-relaxed text-landing-muted">
                                    {{ __('Masuk ke akun AUFLOW untuk melanjutkan pemesanan Anda.') }}
                                </p>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('customer.login.store') }}"
                                class="flex flex-col gap-4"
                                x-on:submit="submittingLogin = true"
                            >
                                @csrf

                                <flux:input
                                    name="phone"
                                    :label="__('Nomor WhatsApp / HP')"
                                    :value="old('is_register') ? '' : old('phone')"
                                    type="tel"
                                    required
                                    autocomplete="tel"
                                    placeholder="812-3456-7890"
                                >
                                    <x-slot name="leading">
                                        <span class="text-sm font-semibold text-landing-muted">+62</span>
                                    </x-slot>
                                </flux:input>

                                <flux:input
                                    name="password"
                                    :label="__('Kata Sandi')"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    viewable
                                />

                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <flux:checkbox name="remember" :label="__('Ingat saya')" :checked="old('remember')" />
                                    @if ($whatsappUrl)
                                        <a
                                            href="{{ $whatsappUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-semibold text-landing-primary transition hover:text-landing-primary-strong hover:underline"
                                            data-test="lupa-password-wa-link"
                                        >
                                            {{ __('Lupa Kata Sandi? Bantuan Admin') }}
                                        </a>
                                    @endif
                                </div>

                                <button
                                    type="submit"
                                    data-test="customer-login-submit"
                                    x-bind:disabled="submittingLogin"
                                    class="auth-btn-primary mt-1 flex h-12 w-full cursor-pointer items-center justify-center rounded-xl px-5 text-sm font-semibold focus:outline-hidden focus:ring-2 focus:ring-landing-primary focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                                >
                                    <span x-show="! submittingLogin">{{ __('Masuk') }}</span>
                                    <span x-show="submittingLogin" x-cloak>{{ __('Memproses…') }}</span>
                                </button>
                            </form>

                            <div class="my-5 flex items-center gap-3">
                                <div class="h-px flex-1 bg-landing-line"></div>
                                <span class="shrink-0 text-[11px] font-medium text-landing-muted">{{ __('atau') }}</span>
                                <div class="h-px flex-1 bg-landing-line"></div>
                            </div>

                            <a
                                href="{{ route('auth.google.redirect') }}"
                                data-test="google-login-button"
                                class="flex h-11 w-full items-center justify-center gap-2.5 rounded-xl border border-landing-line bg-white px-4 text-sm font-semibold text-landing-ink transition hover:border-landing-primary/45 hover:bg-landing-mist/60"
                            >
                                <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                                <span>{{ __('Masuk dengan Google') }}</span>
                            </a>

                            <p class="mt-5 text-center text-xs text-landing-muted">
                                {{ __('Belum punya akun?') }}
                                <button
                                    type="button"
                                    x-on:click="switchMode('register')"
                                    class="cursor-pointer font-semibold text-landing-primary transition hover:text-landing-primary-strong hover:underline"
                                >
                                    {{ __('Daftar sekarang') }}
                                </button>
                            </p>
                        </div>
                    </section>
                </div>
            </main>

            <footer class="w-full py-4 text-center text-xs text-landing-muted">
                &copy; {{ date('Y') }} {{ config('app.name', 'Auflow') }} &middot; CV. Aufa
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
