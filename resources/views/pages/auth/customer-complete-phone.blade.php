<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <title>{{ __('Lengkapi Nomor WhatsApp') }} - {{ config('app.name', 'Auflow') }}</title>
    </head>
    <body class="landing-canvas min-h-screen overflow-x-clip font-sans text-ink antialiased selection:bg-primary-soft selection:text-primary">
        <div class="relative flex min-h-screen flex-col justify-between">
            <div class="pointer-events-none fixed -top-28 -left-24 size-[24rem] rounded-full bg-brand-bright/20 blur-[95px] landing-orb-a -z-10" aria-hidden="true"></div>
            <div class="pointer-events-none fixed -right-24 bottom-20 size-[22rem] rounded-full bg-primary-soft/60 blur-[100px] landing-orb-b -z-10" aria-hidden="true"></div>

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

            <main class="flex flex-1 items-center justify-center p-4 py-10 sm:p-6 md:p-10">
                <div
                    x-data="{ submitting: false }"
                    class="glass-card hero-reveal flex w-full max-w-xl flex-col overflow-hidden rounded-[2rem] p-6 sm:p-8 md:p-10"
                >
                    <div class="flex flex-col gap-1 mb-6 text-center">
                        <span class="text-xs font-semibold uppercase tracking-wider text-primary">{{ __('Lengkapi Data Pelanggan') }}</span>
                        <flux:heading size="xl" level="1" class="text-ink!">{{ __('Nomor WhatsApp untuk Pengantaran') }}</flux:heading>
                        <flux:text class="text-muted!">
                            {{ __('Halo, :name. Lengkapi nomor WhatsApp aktif Anda agar kurir resmi depot dapat berkoordinasi dan mengantar galon ke alamat Anda.', ['name' => $pelanggan->nama]) }}
                        </flux:text>
                    </div>

                    {{-- Info Box --}}
                    <div class="mb-6 rounded-xl bg-surface-low p-4 border border-line text-xs text-muted flex items-start gap-3">
                        <div class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-primary">
                            <flux:icon.shield-check class="size-4" />
                        </div>
                        <div>
                            <strong class="text-ink font-semibold block">{{ __('Privasi Nomor Terlindungi') }}</strong>
                            <span>{{ __('Nomor WhatsApp hanya digunakan untuk keperluan pengantaran pesanan air galon CV. Aufa Depot.') }}</span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('customer.phone.update') }}"
                        class="flex flex-col gap-5"
                        x-on:submit="submitting = true"
                    >
                        @csrf

                        <div>
                            <flux:input
                                name="phone"
                                :label="__('Nomor WhatsApp / HP Aktif')"
                                :value="old('phone', $pelanggan->no_hp ? '0'.substr($pelanggan->no_hp, 2) : '')"
                                type="tel"
                                required
                                autofocus
                                placeholder="812-3456-7890"
                            >
                                <x-slot name="leading">
                                    <span class="text-sm font-semibold text-muted">+62</span>
                                </x-slot>
                            </flux:input>
                            <p class="mt-1 text-xs text-muted">{{ __('Masukkan nomor seluler aktif, diawali 08 atau 8, misalnya 081234567890.') }}</p>
                        </div>

                        <flux:button
                            variant="primary"
                            type="submit"
                            class="w-full"
                            data-test="customer-complete-phone-submit"
                            x-bind:disabled="submitting"
                        >
                            <span x-show="! submitting">{{ __('Simpan Nomor WhatsApp') }} &rarr;</span>
                            <span x-show="submitting" x-cloak>{{ __('Menyimpan…') }}</span>
                        </flux:button>
                    </form>

                    <div class="mt-6 flex items-center justify-center border-t border-line pt-4 text-center">
                        <a href="{{ route('home') }}" class="text-xs font-medium text-muted hover:text-primary transition">
                            {{ __('Lewati untuk sekarang dan kembali ke beranda') }}
                        </a>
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

