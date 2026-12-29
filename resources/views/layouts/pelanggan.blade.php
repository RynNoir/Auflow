<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="landing-canvas min-h-screen overflow-x-clip font-sans text-ink antialiased selection:bg-primary-soft selection:text-primary flex flex-col justify-between">
        {{-- Navbar Pelanggan Resmi Auflow (Floating Glass) --}}
        <x-customer-navbar :floating="true" />

        <main class="relative flex-1 pb-[calc(5.5rem+env(safe-area-inset-bottom))] md:pb-0">
            <div class="pointer-events-none fixed -top-28 -left-24 size-[24rem] rounded-full bg-brand-bright/18 blur-[100px] landing-orb-a -z-10" aria-hidden="true"></div>
            <div class="pointer-events-none fixed -right-24 bottom-20 size-[22rem] rounded-full bg-primary-soft/55 blur-[100px] landing-orb-b -z-10" aria-hidden="true"></div>
            {{ $slot }}
        </main>

        {{-- Footer Deep Teal (desktop; pada HP digantikan Bottom Navigation bergaya aplikasi mobile) --}}
        <footer class="footer-deep-teal relative mt-8 hidden overflow-hidden text-sm text-white/80 md:block">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="flex flex-col items-center justify-between gap-6 sm:flex-row">
                    <div class="flex items-center gap-3 rounded-2xl bg-white/95 px-4 py-2 shadow-lg">
                        <x-app-logo />
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-6 text-xs font-medium">
                        <a href="{{ route('home') }}#hero" class="text-white/85 transition hover:text-primary-soft">{{ __('Beranda') }}</a>
                        <a href="{{ route('home') }}#harga" class="text-white/85 transition hover:text-primary-soft">{{ __('Layanan & Harga') }}</a>
                        <a href="{{ route('home') }}#cara-pesan" class="text-white/85 transition hover:text-primary-soft">{{ __('Cara Pesan') }}</a>
                        <a href="{{ route('home') }}#lokasi-cabang" class="text-white/85 transition hover:text-primary-soft">{{ __('Lokasi Cabang') }}</a>
                        <a href="{{ route('login') }}" class="rounded-full border border-white/25 bg-white/10 px-4 py-1.5 font-semibold text-white transition hover:bg-white/20">{{ __('Portal Masuk Staf') }}</a>
                    </div>
                </div>

                <div class="mt-8 border-t border-white/15 pt-6 text-center text-xs text-white/65">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'Auflow') }} — CV. Aufa. Digitalisasi Distribusi Air Minum Galon. Seluruh hak cipta dilindungi.</p>
                </div>
            </div>
        </footer>

        {{-- Bottom Navigation khusus tampilan HP pelanggan (selaras dengan NavigationBar Flutter) --}}
        <x-customer-mobile-bottom-nav />

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
