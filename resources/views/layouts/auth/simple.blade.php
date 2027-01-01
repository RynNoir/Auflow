<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="auth-page-bg relative isolate min-h-screen overflow-x-clip font-sans text-landing-ink antialiased selection:bg-landing-glow selection:text-landing-primary-strong">
        {{-- Ambient Background senada dengan halaman autentikasi pelanggan --}}
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="auth-page-ripple absolute inset-0"></div>

            <div class="auth-bg-bubble top-[10%] left-[4%] size-16 opacity-60 sm:size-20" style="animation-delay: -1.2s; animation-duration: 12s;"></div>
            <div class="auth-bg-bubble top-[44%] left-[3%] hidden size-10 opacity-45 md:block" style="animation-delay: -5.4s; animation-duration: 15s;"></div>
            <div class="auth-bg-bubble bottom-[14%] left-[9%] size-24 opacity-42 sm:size-28" style="animation-delay: -3.2s; animation-duration: 16s;"></div>
            <div class="auth-bg-bubble top-[16%] right-[5%] size-14 opacity-55 sm:size-16" style="animation-delay: -2.6s; animation-duration: 13s;"></div>
            <div class="auth-bg-bubble top-[54%] right-[3%] hidden size-12 opacity-40 lg:block" style="animation-delay: -7.1s; animation-duration: 14s;"></div>
            <div class="auth-bg-bubble bottom-[10%] right-[8%] size-20 opacity-45 sm:size-24" style="animation-delay: -4.8s; animation-duration: 17s;"></div>

            <svg
                class="absolute inset-x-0 bottom-0 h-44 w-full opacity-55 sm:h-56"
                viewBox="0 0 1440 240"
                fill="none"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <defs>
                    <linearGradient id="auflow-staff-wave-fill" x1="0" y1="0" x2="1440" y2="240" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-glow)" stop-opacity="0.32" />
                        <stop offset="50%" stop-color="white" stop-opacity="0.22" />
                        <stop offset="100%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.12" />
                    </linearGradient>
                    <linearGradient id="auflow-staff-wave-stroke-1" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.06" />
                        <stop offset="35%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.22" />
                        <stop offset="70%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.18" />
                        <stop offset="100%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.05" />
                    </linearGradient>
                    <linearGradient id="auflow-staff-wave-stroke-2" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" style="stop-color: var(--color-landing-accent)" stop-opacity="0.04" />
                        <stop offset="50%" stop-color="white" stop-opacity="0.65" />
                        <stop offset="100%" style="stop-color: var(--color-landing-primary)" stop-opacity="0.12" />
                    </linearGradient>
                </defs>
                <path
                    d="M0 142 C240 96, 420 194, 720 148 C1020 102, 1220 176, 1440 124 L1440 240 L0 240 Z"
                    fill="url(#auflow-staff-wave-fill)"
                />
                <path
                    d="M0 142 C240 96, 420 194, 720 148 C1020 102, 1220 176, 1440 124"
                    stroke="url(#auflow-staff-wave-stroke-1)"
                    stroke-width="1.25"
                />
                <path
                    d="M0 174 C300 126, 520 212, 820 162 C1100 116, 1280 184, 1440 150"
                    stroke="url(#auflow-staff-wave-stroke-2)"
                    stroke-width="1.15"
                />
            </svg>
        </div>

        <div class="relative flex min-h-svh flex-col items-center justify-center p-4 py-8 sm:p-6 md:p-10">
            <div class="w-full max-w-[440px]">
                <div class="hero-reveal flex flex-col gap-6 rounded-[26px] border border-white/90 bg-white/96 p-7 shadow-[0_4px_14px_rgba(7,86,107,0.06),0_26px_60px_-28px_rgba(7,86,107,0.3)] backdrop-blur-md sm:p-9">
                    <a href="{{ route('home') }}" class="flex items-center justify-center self-center transition opacity-95 hover:opacity-100" wire:navigate>
                        <img
                            src="{{ asset('images/huruf_auflow.png') }}"
                            alt="{{ config('app.name', 'Auflow') }}"
                            class="h-14 w-auto object-contain"
                        />
                    </a>

                    <div class="h-px w-full bg-landing-mist"></div>

                    {{ $slot }}
                </div>

                <p class="mt-5 text-center text-xs text-landing-muted">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Auflow') }} &middot; CV. Aufa
                </p>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
