<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth scroll-pt-20">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Auflow') }} — Air Minum Isi Ulang & Pengantaran CV. Aufa</title>
        <meta name="description" content="Layanan resmi distribusi dan pengantaran air minum isi ulang CV. Aufa di Kota Padang. Transparansi harga walk-in dan COD serta lokasi depot cabang.">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        <!-- Leaflet CSS -->
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
            crossorigin=""
        />

        <style>
            /* Isolasi layer Leaflet agar tidak pernah menutupi sticky navbar saat di-scroll */
            #branch-map,
            .leaflet-container {
                isolation: isolate;
                z-index: 1 !important;
            }
            .leaflet-pane {
                z-index: 2 !important;
            }
            .leaflet-top,
            .leaflet-bottom {
                z-index: 3 !important;
            }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="landing-canvas relative isolate min-h-screen overflow-x-clip font-sans text-ink antialiased selection:bg-primary-soft selection:text-primary">
        {{-- Satu kanvas ambient global dari y=0 (di belakang navbar) hingga footer tanpa batas sambungan --}}
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="liquid-light-layer absolute inset-0"></div>
            <div class="landing-ripples"></div>
            <div class="landing-orb-a absolute -top-28 -left-24 size-[32rem] rounded-full bg-brand-bright/22 blur-[110px]"></div>
            <div class="landing-orb-b absolute -right-24 top-16 size-[30rem] rounded-full bg-info-soft/75 blur-[115px]"></div>
            <div class="absolute left-1/2 top-[30%] -translate-x-1/2 size-[38rem] rounded-full bg-primary-soft/48 blur-[130px]"></div>
            <div class="landing-orb-a absolute -left-28 top-[56%] size-[32rem] rounded-full bg-brand-bright/18 blur-[125px]"></div>
            <div class="landing-orb-b absolute -right-24 bottom-[10%] size-[34rem] rounded-full bg-primary-soft/55 blur-[130px]"></div>
        </div>

        {{-- Navbar Terpadu (Floating Glass pada Beranda) --}}
        <x-customer-navbar :whatsapp-url="$whatsappUrl" :floating="true" />

        <main class="relative">

            {{-- HERO SECTION — Immersive Centered Hero dengan kesan gelap teal & gradasi menyatu tanpa batas --}}
            <section id="hero" class="relative -mt-20 flex min-h-fit items-center overflow-x-clip pt-28 pb-16 sm:min-h-[min(92vh,840px)] sm:pt-36 sm:pb-32 lg:pt-40 lg:pb-36 scroll-mt-20">
                {{-- Background foto asli CV. Aufa (100% file asli, melarut mulus via CSS mask-image) --}}
                <div class="hero-photo-stage pointer-events-none absolute inset-x-0 top-0 -bottom-20 overflow-hidden sm:-bottom-24" aria-hidden="true">
                    <div
                        class="hero-immersive-bg absolute inset-0"
                        style="background-image: url('{{ asset('images/depot-hero.jpg') }}');"
                    ></div>
                    <div class="hero-immersive-overlay absolute inset-0"></div>
                </div>

                {{-- 3D Floating Glass Water Orbs — tampil di mobile (area sudut) maupun desktop --}}
                <div class="pointer-events-none absolute top-24 left-3 z-0 sm:top-28 sm:left-[6%] lg:left-[10%]" data-parallax="16" aria-hidden="true">
                    <div class="water-orb size-10 opacity-50 sm:size-14 lg:size-16 lg:opacity-60" style="animation-delay: -1.5s;"></div>
                </div>
                <div class="pointer-events-none absolute bottom-12 right-3 z-0 sm:bottom-28 sm:right-[7%] lg:bottom-32 lg:right-[11%]" data-parallax="-14" aria-hidden="true">
                    <div class="water-orb size-12 opacity-50 sm:size-16 lg:size-20 lg:opacity-60" style="animation-delay: -3.2s;"></div>
                </div>
                <div class="pointer-events-none absolute top-32 right-4 z-0 sm:top-40 sm:right-[12%] lg:right-[16%]" data-parallax="12" aria-hidden="true">
                    <div class="water-orb size-7 opacity-45 sm:size-9 lg:size-10 lg:opacity-55" style="animation-delay: -4.5s;"></div>
                </div>
                <div class="pointer-events-none absolute bottom-20 left-4 z-0 sm:hidden" aria-hidden="true">
                    <div class="water-orb size-6 opacity-45" style="animation-delay: -2.4s;"></div>
                </div>

                <div class="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                    <div class="hero-reveal inline-flex items-center gap-2 rounded-full border border-white/35 bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-wider text-white uppercase shadow-sm backdrop-blur-md sm:px-4 sm:py-1.5 sm:text-xs">
                        <span class="size-1.5 rounded-full bg-brand-bright sm:size-2"></span>
                        {{ __('Depot Air Minum CV. Aufa') }}
                    </div>

                    <h1 class="hero-reveal hero-reveal-1 mx-auto mt-4 max-w-3xl text-[1.85rem] font-extrabold leading-[1.15] tracking-[-0.03em] text-white drop-shadow-[0_4px_22px_rgba(4,34,44,0.45)] sm:mt-6 sm:text-5xl sm:leading-[1.08] lg:text-[3.75rem]">
                        Air Galon Bersih & Segar, Siap Diantar ke Rumah Anda
                    </h1>

                    <p class="hero-reveal hero-reveal-2 mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-white/92 drop-shadow-[0_2px_12px_rgba(4,34,44,0.4)] sm:mt-6 sm:text-lg">
                        Layanan resmi isi ulang air galon CV. Aufa di Kota Padang. Nikmati kemudahan pesan antar (COD) langsung oleh kurir depot atau ambil langsung di lokasi cabang terdekat dengan harga resmi yang transparan.
                    </p>

                    <div class="hero-reveal hero-reveal-3 mt-6 flex flex-col items-stretch justify-center gap-3 sm:mt-9 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
                        <a
                            href="{{ route('pelanggan.pesan') }}"
                            data-magnetic
                            class="magnetic-btn inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-landing-primary px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-landing-abyss/35 hover:bg-landing-primary-strong focus:outline-hidden focus:ring-2 focus:ring-white/80 focus:ring-offset-2 focus:ring-offset-landing-primary-strong sm:w-auto sm:px-7 sm:py-3.5 sm:text-base"
                            data-test="hero-cta-pesan"
                        >
                            {{-- [US-11] Ikon keranjang belanja menggantikan ikon WhatsApp --}}
                            <svg class="size-4.5 sm:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-10H5.4M7 13l-1.4 7h12.8M7 13L5.4 5M17 13l1.4 7M9 20a1 1 0 100 2 1 1 0 000-2zm8 0a1 1 0 100 2 1 1 0 000-2z"/>
                            </svg>
                            <span>{{ __('Pesan Air Galon') }}</span>
                        </a>

                        <a
                            href="#lokasi-cabang"
                            data-magnetic
                            class="magnetic-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl border border-white/50 bg-white/16 px-5 py-3 text-sm font-semibold text-white backdrop-blur-md hover:bg-white/28 focus:outline-hidden sm:w-auto sm:px-6 sm:py-3.5 sm:text-base"
                        >
                            <svg class="size-4.5 text-primary-soft sm:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{{ __('Lihat Lokasi Cabang') }}</span>
                        </a>
                    </div>

                    <div class="hero-reveal hero-reveal-3 mx-auto mt-8 grid max-w-3xl grid-cols-1 gap-3 sm:mt-12 sm:grid-cols-3 sm:gap-4">
                        <div class="hero-stat-glass rounded-2xl p-3.5 text-left transition duration-200 hover:-translate-y-1 sm:p-4 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Harga Walk-in') }}</div>
                            <div class="mt-1 text-xl font-extrabold tracking-tight text-landing-primary-strong tabular-nums sm:mt-1.5 sm:text-2xl">Rp{{ number_format($hargaWalkIn, 0, ',', '.') }}</div>
                        </div>

                        <div class="hero-stat-glass rounded-2xl p-3.5 text-left transition duration-200 hover:-translate-y-1 sm:p-4 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Harga COD Antar') }}</div>
                            <div class="mt-1 text-xl font-extrabold tracking-tight text-landing-primary tabular-nums sm:mt-1.5 sm:text-2xl">Rp{{ number_format($hargaCod, 0, ',', '.') }}</div>
                        </div>

                        <div class="hero-stat-glass rounded-2xl p-3.5 text-left transition duration-200 hover:-translate-y-1 sm:p-4 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Jangkauan') }}</div>
                            <div class="mt-1 text-lg font-extrabold tracking-tight text-deep sm:mt-1.5 sm:text-xl">Kota Padang</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SECTION LAYANAN & HARGA --}}
            <section id="harga" class="scroll-reveal relative py-20 sm:py-28 scroll-mt-20">
                {{-- Animasi gelembung air lembut di sisi luar konten --}}
                <div class="pointer-events-none hidden md:block absolute top-14 left-[4%] z-0" aria-hidden="true">
                    <div class="water-orb size-14 opacity-70" style="animation-delay: -1.2s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute top-32 right-[5%] z-0" aria-hidden="true">
                    <div class="water-orb size-20 opacity-65" style="animation-delay: -4.1s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute bottom-12 left-[8%] z-0" aria-hidden="true">
                    <div class="water-orb size-10 opacity-60" style="animation-delay: -2.6s;"></div>
                </div>

                <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <div class="inline-flex items-center rounded-full border border-white/90 bg-white/75 px-4 py-1 text-xs font-semibold tracking-wider text-primary uppercase shadow-2xs backdrop-blur-md">{{ __('Transparansi Tarif') }}</div>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-[-0.02em] text-deep sm:text-4xl lg:text-[2.75rem]">
                            Daftar Harga Resmi CV. Aufa
                        </h2>
                        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-muted">
                            Harga seragam dan transparan di seluruh depot resmi CV. Aufa. Tanpa biaya tersembunyi.
                        </p>
                    </div>

                    <div class="mt-14 grid gap-7 grid-cols-1 {{ $galonBaru !== [] ? 'md:grid-cols-3 max-w-7xl' : 'md:grid-cols-2 max-w-4xl' }} mx-auto items-stretch">
                        {{-- Kartu Walk-in --}}
                        <div class="glass-card flex flex-col justify-between rounded-[2rem] p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                            <div>
                                <div class="flex items-center justify-between">
                                    <span class="rounded-full border border-white/80 bg-surface-low/90 px-3 py-1 text-xs font-semibold text-deep">
                                        {{ __('Beli di Depot') }}
                                    </span>
                                    <span class="text-xs font-medium text-muted">Walk-in</span>
                                </div>

                                <h3 class="mt-5 text-xl font-bold text-deep">Isi Ulang Walk-in</h3>
                                <p class="mt-2 text-sm leading-relaxed text-muted">
                                    Bawa galon kosong Anda dan isi langsung di depot cabang resmi CV. Aufa terdekat.
                                </p>

                                <div class="mt-6 flex items-baseline gap-1.5 border-y border-primary-soft/80 py-5">
                                    <span class="text-4xl font-extrabold tracking-tight text-primary tabular-nums" data-test="price-walk-in">
                                        Rp{{ number_format($hargaWalkIn, 0, ',', '.') }}
                                    </span>
                                    <span class="text-sm font-medium text-muted">/ galon</span>
                                </div>

                                <ul class="mt-6 space-y-3 text-xs text-muted">
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Proses pengisian langsung di tempat</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Pembayaran Tunai & QRIS di Kasir</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Tersedia di seluruh cabang aktif</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="mt-8">
                                <a
                                    href="#lokasi-cabang"
                                    class="block w-full rounded-2xl border border-white/90 bg-white/85 py-3.5 text-center text-sm font-semibold text-deep shadow-2xs transition hover:bg-primary-soft/60"
                                >
                                    {{ __('Cari Depot Terdekat') }}
                                </a>
                            </div>
                        </div>

                        {{-- Kartu COD / Antar-Jemput --}}
                        <div class="glass-card-featured relative flex flex-col justify-between rounded-[2rem] p-8 transition duration-300 hover:-translate-y-1.5">
                            <div class="absolute -top-3.5 right-7 rounded-full bg-primary px-3.5 py-1 text-xs font-semibold text-white shadow-md shadow-primary/30">
                                {{ __('Layanan Utama') }}
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <span class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">
                                        {{ __('Antar ke Alamat') }}
                                    </span>
                                    <span class="text-xs font-medium text-muted">COD / Delivery</span>
                                </div>

                                <h3 class="mt-5 text-xl font-bold text-deep">Isi Ulang COD (Antar)</h3>
                                <p class="mt-2 text-sm leading-relaxed text-muted">
                                    Pesan dari rumah, kurir kami menjemput galon kosong dan mengantar galon isi ulang langsung ke pintu Anda.
                                </p>

                                <div class="mt-6 flex items-baseline gap-1.5 border-y border-primary/15 py-5">
                                    <span class="text-4xl font-extrabold tracking-tight text-primary tabular-nums" data-test="price-cod">
                                        Rp{{ number_format($hargaCod, 0, ',', '.') }}
                                    </span>
                                    <span class="text-sm font-medium text-muted">/ galon</span>
                                </div>

                                <ul class="mt-6 space-y-3 text-xs text-muted">
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Diantar langsung ke alamat Anda</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Bayar saat air galon tiba (Tunai / QR)</span>
                                    </li>
                                    <li class="flex items-center gap-2.5">
                                        <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                        <span>Praktis tanpa perlu keluar rumah</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="mt-8">
                                @if ($whatsappUrl)
                                    <a
                                        href="{{ $whatsappUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="block w-full rounded-2xl bg-primary py-3.5 text-center text-sm font-semibold text-white shadow-lg shadow-primary/25 transition hover:bg-primary-strong hover:shadow-xl hover:shadow-primary/30"
                                        data-test="card-cta-cod"
                                    >
                                        {{ __('Pesan Antar via WhatsApp') }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Kartu Galon Baru (tampil bila config auflow.galon_baru terisi) --}}
                        @if($galonBaru !== [])
                            <div class="glass-card flex flex-col justify-between rounded-[2rem] p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-test="card-galon-baru">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="rounded-full bg-warning-soft px-3 py-1 text-xs font-semibold text-warning">
                                            {{ __('Depot & Antar') }}
                                        </span>
                                        <span class="text-xs font-medium text-muted">Galon Baru</span>
                                    </div>

                                    <h3 class="mt-5 text-xl font-bold text-deep">Galon Baru</h3>
                                    <p class="mt-2 text-sm leading-relaxed text-muted">
                                        Beli galon baru resmi CV. Aufa di depot atau pesan antar. Harganya sama.
                                    </p>

                                    <ul class="mt-6 divide-y divide-primary-soft/80 border-y border-primary-soft/80" data-test="price-galon-baru">
                                        @foreach ($galonBaru as $produk)
                                            <li class="flex items-baseline justify-between gap-3 py-2.5">
                                                <span class="text-sm text-ink">{{ $produk['nama'] }}</span>
                                                <span class="shrink-0 font-bold text-deep tabular-nums">Rp{{ number_format($produk['harga'], 0, ',', '.') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <ul class="mt-6 space-y-3 text-xs text-muted">
                                        <li class="flex items-center gap-2.5">
                                            <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                            <span>Galon standar resmi & higienis CV. Aufa</span>
                                        </li>
                                        <li class="flex items-center gap-2.5">
                                            <svg class="size-4 shrink-0 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                            <span>Material food-grade, tebal, & tahan lama</span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="mt-8 space-y-2">
                                    <a
                                        href="#lokasi-cabang"
                                        class="block w-full rounded-2xl border border-white/90 bg-white/85 py-3.5 text-center text-sm font-semibold text-deep shadow-2xs transition hover:bg-primary-soft/60"
                                    >
                                        {{ __('Cari Depot Terdekat') }}
                                    </a>
                                    @if ($whatsappGalonBaruUrl ?? $whatsappUrl)
                                        <a
                                            href="{{ $whatsappGalonBaruUrl ?? $whatsappUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="block w-full text-center text-xs font-semibold text-primary hover:underline py-1"
                                        >
                                            {{ __('Tanya Stok Galon via WhatsApp') }} &rarr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- SECTION CARA PESAN — Clean Modern, Soft Corporate --}}
            <section id="cara-pesan" class="scroll-reveal relative py-14 sm:py-20 scroll-mt-20">
                {{-- Latar landing-wash lembut yang membaur halus di tepi atas dan bawah tanpa garis batas --}}
                <div class="pointer-events-none absolute inset-0 -z-0 bg-[linear-gradient(180deg,rgba(234,246,248,0)_0%,rgba(234,246,248,0.92)_12%,rgba(234,246,248,0.96)_88%,rgba(234,246,248,0)_100%)]" aria-hidden="true"></div>

                <div class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    {{-- Header Ringkas & Tegas --}}
                    <div class="mx-auto max-w-3xl text-center">
                        <span class="inline-flex items-center rounded-full bg-landing-badge px-3.5 py-1 text-[11px] font-bold tracking-[0.12em] text-landing-primary uppercase">
                            {{ __('Alur Pemesanan') }}
                        </span>
                        <h2 class="mt-3 text-3xl font-bold leading-tight tracking-[-0.02em] text-landing-heading sm:text-4xl lg:whitespace-nowrap lg:text-[2.5rem]">
                            Cara Mudah Pesan Air Galon
                        </h2>
                        <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-landing-body sm:text-base">
                            Hanya 3 langkah praktis, dari pemesanan hingga galon tiba di rumah.
                        </p>
                    </div>

                    {{-- Timeline Container (Horizontal di md+, Vertical di mobile) --}}
                    <div class="relative mt-9 md:mt-10">
                        {{-- Garis penghubung tipis (Desktop & Tablet) --}}
                        <div class="pointer-events-none hidden md:block absolute top-6 left-[16.666%] right-[16.666%] h-[1.5px] bg-landing-line" aria-hidden="true">
                            <div class="cara-pesan-track-fill h-full w-full bg-landing-primary/55"></div>
                        </div>

                        {{-- Garis penghubung tipis (Mobile) --}}
                        <div class="pointer-events-none md:hidden absolute top-6 bottom-10 left-[23px] w-[1.5px] bg-landing-line" aria-hidden="true">
                            <div class="cara-pesan-track-fill-vertical h-full w-full bg-landing-primary/55"></div>
                        </div>

                        <ol class="grid grid-cols-1 gap-5 md:grid-cols-3 md:gap-6">
                            @php
                                $sudahLoginPelanggan = auth('pelanggan')->check();
                                $urlLangkah1 = $sudahLoginPelanggan ? route('pelanggan.pesan') : route('customer.login');
                                $urlLangkah2 = route('pelanggan.pesan');
                                $urlLangkah3 = route('pelanggan.riwayat');
                            @endphp

                            {{-- LANGKAH 01 — Masuk & Pilih Pesanan --}}
                            <li class="cara-pesan-step cara-pesan-step-1 relative flex gap-4 md:flex-col md:items-center md:gap-0">
                                <div class="relative z-10 flex shrink-0 flex-col items-center">
                                    <div class="cara-pesan-node flex size-12 items-center justify-center rounded-full border border-landing-primary/35 bg-white text-sm font-bold text-landing-primary shadow-xs tabular-nums">
                                        01
                                    </div>
                                    <div class="hidden md:block h-5 w-[1.5px] bg-landing-primary/25" aria-hidden="true"></div>
                                </div>

                                <a
                                    href="{{ $urlLangkah1 }}"
                                    data-test="cara-pesan-step-1"
                                    aria-label="Langkah 01: Masuk & Pilih Pesanan"
                                    class="cara-pesan-card relative flex h-full w-full cursor-pointer flex-col justify-between rounded-[22px] p-6 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-landing-primary focus-visible:ring-offset-2 focus-visible:ring-offset-landing-wash"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="cara-pesan-icon-box inline-flex size-11 items-center justify-center rounded-xl bg-landing-badge text-landing-primary">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-10H5.4M7 13l-1.4 7h12.8M7 13L5.4 5M17 13l1.4 7M9 20a1 1 0 100 2 1 1 0 000-2zm8 0a1 1 0 100 2 1 1 0 000-2z" />
                                            </svg>
                                        </div>
                                        <span class="cara-pesan-numeral text-3xl font-bold leading-none tracking-tight text-landing-heading/12 select-none tabular-nums" aria-hidden="true">01</span>
                                    </div>

                                    <div class="mt-4">
                                        <h3 class="text-lg font-bold tracking-tight text-landing-heading">Masuk &amp; Pilih Pesanan</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-landing-body">
                                            Masuk dengan nomor HP atau akun Google, lalu pilih jenis galon dan jumlah yang dibutuhkan langsung dari website.
                                        </p>
                                    </div>

                                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-landing-line pt-3.5">
                                        <span class="text-xs font-medium text-landing-body">Air isi ulang &amp; galon baru</span>
                                        <span class="cara-pesan-arrow inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-landing-primary text-white">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </span>
                                    </div>
                                </a>
                            </li>

                            {{-- LANGKAH 02 — Pilih Cabang & Isi Alamat --}}
                            <li class="cara-pesan-step cara-pesan-step-2 relative flex gap-4 md:flex-col md:items-center md:gap-0">
                                <div class="relative z-10 flex shrink-0 flex-col items-center">
                                    <div class="cara-pesan-node flex size-12 items-center justify-center rounded-full border border-landing-primary/35 bg-white text-sm font-bold text-landing-primary shadow-xs tabular-nums">
                                        02
                                    </div>
                                    <div class="hidden md:block h-5 w-[1.5px] bg-landing-primary/25" aria-hidden="true"></div>
                                </div>

                                <a
                                    href="{{ $urlLangkah2 }}"
                                    data-test="cara-pesan-step-2"
                                    aria-label="Langkah 02: Pilih Cabang & Isi Alamat"
                                    class="cara-pesan-card relative flex h-full w-full cursor-pointer flex-col justify-between rounded-[22px] p-6 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-landing-primary focus-visible:ring-offset-2 focus-visible:ring-offset-landing-wash"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="cara-pesan-icon-box inline-flex size-11 items-center justify-center rounded-xl bg-landing-badge text-landing-primary">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </div>
                                        <span class="cara-pesan-numeral text-3xl font-bold leading-none tracking-tight text-landing-heading/12 select-none tabular-nums" aria-hidden="true">02</span>
                                    </div>

                                    <div class="mt-4">
                                        <h3 class="text-lg font-bold tracking-tight text-landing-heading">Pilih Cabang &amp; Isi Alamat</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-landing-body">
                                            Tentukan depot CV. Aufa terdekat, masukkan alamat pengantaran, dan pilih metode bayar tunai atau QRIS.
                                        </p>
                                    </div>

                                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-landing-line pt-3.5">
                                        <span class="text-xs font-medium text-landing-body">Tunai atau QRIS</span>
                                        <span class="cara-pesan-arrow inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-landing-primary text-white">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </span>
                                    </div>
                                </a>
                            </li>

                            {{-- LANGKAH 03 — Diantar & Bayar di Tempat --}}
                            <li class="cara-pesan-step cara-pesan-step-3 relative flex gap-4 md:flex-col md:items-center md:gap-0">
                                <div class="relative z-10 flex shrink-0 flex-col items-center">
                                    <div class="cara-pesan-node flex size-12 items-center justify-center rounded-full border border-landing-primary/35 bg-white text-sm font-bold text-landing-primary shadow-xs tabular-nums">
                                        03
                                    </div>
                                    <div class="hidden md:block h-5 w-[1.5px] bg-landing-primary/25" aria-hidden="true"></div>
                                </div>

                                <a
                                    href="{{ $urlLangkah3 }}"
                                    data-test="cara-pesan-step-3"
                                    aria-label="Langkah 03: Diantar & Bayar di Tempat"
                                    class="cara-pesan-card relative flex h-full w-full cursor-pointer flex-col justify-between rounded-[22px] p-6 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-landing-primary focus-visible:ring-offset-2 focus-visible:ring-offset-landing-wash"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="cara-pesan-icon-box inline-flex size-11 items-center justify-center rounded-xl bg-landing-badge text-landing-primary">
                                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                            </svg>
                                        </div>
                                        <span class="cara-pesan-numeral text-3xl font-bold leading-none tracking-tight text-landing-heading/12 select-none tabular-nums" aria-hidden="true">03</span>
                                    </div>

                                    <div class="mt-4">
                                        <h3 class="text-lg font-bold tracking-tight text-landing-heading">Diantar &amp; Bayar di Tempat</h3>
                                        <p class="mt-2 text-sm leading-relaxed text-landing-body">
                                            Pantau status pesanan secara langsung hingga kurir tiba di alamat Anda. Lakukan pembayaran saat galon diterima.
                                        </p>
                                    </div>

                                    <div class="mt-5 flex items-center justify-between gap-2 border-t border-landing-line pt-3.5">
                                        <span class="text-xs font-medium text-landing-body">Pantau status pesanan</span>
                                        <span class="cara-pesan-arrow inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-landing-primary text-white">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </span>
                                    </div>
                                </a>
                            </li>
                        </ol>
                    </div>

                    {{-- Tautan ringkas di bawah langkah --}}
                    <div class="mt-7 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm">
                        <a
                            href="{{ route('pelanggan.pesan') }}"
                            class="inline-flex items-center gap-1.5 font-semibold text-landing-primary transition hover:text-landing-heading"
                        >
                            <span>Mulai Pesan Sekarang</span>
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                        <span class="hidden sm:inline text-landing-line" aria-hidden="true">|</span>
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="font-medium text-landing-body transition hover:text-landing-heading"
                            >
                                Butuh bantuan? Hubungi admin WhatsApp
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- SECTION PETA LOKASI CABANG --}}
            <section id="lokasi-cabang" class="scroll-reveal relative overflow-x-clip py-16 sm:py-24 lg:py-28 scroll-mt-20">
                {{-- Animasi gelembung air lembut di sisi luar konten --}}
                <div class="pointer-events-none hidden md:block absolute top-12 left-[5%] z-0" aria-hidden="true">
                    <div class="water-orb size-16 opacity-65" style="animation-delay: -2s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute top-28 right-[4%] z-0" aria-hidden="true">
                    <div class="water-orb size-11 opacity-60" style="animation-delay: -4.4s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute bottom-12 right-[7%] z-0" aria-hidden="true">
                    <div class="water-orb size-20 opacity-65" style="animation-delay: -1.4s;"></div>
                </div>

                <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <div class="inline-flex items-center rounded-full border border-white/90 bg-white/75 px-4 py-1 text-xs font-semibold tracking-wider text-primary uppercase shadow-2xs backdrop-blur-md">{{ __('Jaringan Depot CV. Aufa') }}</div>
                        <h2 class="mt-4 text-2xl font-extrabold tracking-[-0.02em] text-deep sm:text-4xl lg:text-[2.75rem]">
                            Lokasi Depot Cabang di Kota Padang
                        </h2>
                        <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                            Kunjungi langsung atau temukan depot terdekat yang siap melayani pengantaran air galon ke wilayah tempat tinggal Anda.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-6 sm:mt-14 sm:gap-8 lg:grid-cols-12 items-start">
                        {{-- Kontainer Peta Leaflet --}}
                        <div class="min-w-0 lg:col-span-8">
                            <div class="glass-card relative z-0 isolate overflow-hidden rounded-[1.5rem] p-2 sm:rounded-[2rem] sm:p-3">
                                <div class="relative overflow-hidden rounded-[1.1rem] bg-surface-low sm:rounded-[1.4rem]">
                                    <div
                                        id="branch-map"
                                        class="relative z-0 h-[320px] w-full sm:h-[400px] lg:h-[480px]"
                                        data-branches="{{ json_encode($branches) }}"
                                    ></div>

                                    {{-- Fallback jika JavaScript nonaktif atau data kosong --}}
                                    @if($branches->isEmpty())
                                        <div class="absolute inset-0 flex flex-col items-center justify-center bg-surface-low p-6 text-center">
                                            <svg class="size-12 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <div class="mt-3 font-semibold text-ink">{{ __('Belum ada cabang aktif yang terdaftar') }}</div>
                                            <p class="mt-1 text-sm text-muted">Informasi titik koordinat depot cabang sedang dalam penyesuaian data mitra.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted px-2">
                                <span>* Klik pada marker peta untuk melihat nama dan alamat cabang</span>
                                <span>Data peta &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="underline hover:text-primary">OpenStreetMap</a> contributors</span>
                            </div>
                        </div>

                        {{-- Panel Daftar Cabang --}}
                        <div class="min-w-0 lg:col-span-4">
                            <div class="glass-card rounded-[1.5rem] p-4 sm:rounded-[2rem] sm:p-6">
                                <div class="flex items-center justify-between border-b border-primary-soft/80 pb-4">
                                    <div class="font-bold text-deep">Daftar Depot Cabang</div>
                                    <span class="rounded-full bg-primary-soft px-3 py-0.5 text-xs font-semibold text-primary" data-test="branch-count">
                                        {{ $branches->count() }} Cabang
                                    </span>
                                </div>

                                <div class="mt-4 space-y-3 max-h-[460px] overflow-y-auto pr-1">
                                    @forelse($branches as $branch)
                                        @php
                                            $statusBadgeClass = match ($branch['is_buka']) {
                                                true => 'bg-success-soft text-success border-success/20',
                                                false => 'bg-danger-soft text-danger border-danger/20',
                                                null => 'bg-surface-low text-muted border-line',
                                            };
                                            $statusDotClass = match ($branch['is_buka']) {
                                                true => 'bg-success',
                                                false => 'bg-danger',
                                                null => 'bg-muted',
                                            };
                                        @endphp
                                        <div
                                            class="group cursor-pointer rounded-2xl border border-landing-line bg-white p-4 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-landing-primary hover:shadow-md"
                                            onclick="focusBranchMarker({{ (float) $branch['latitude'] }}, {{ (float) $branch['longitude'] }})"
                                            data-test="branch-card-{{ $branch['id'] }}"
                                        >
                                            <div class="flex items-start justify-between gap-2">
                                                <h4 class="text-sm font-bold text-landing-heading transition group-hover:text-landing-primary">
                                                    {{ $branch['nama'] }}
                                                </h4>
                                                <span
                                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusBadgeClass }}"
                                                    data-test="branch-status-{{ $branch['id'] }}"
                                                >
                                                    <span class="size-1.5 rounded-full {{ $statusDotClass }}"></span>
                                                    {{ $branch['status_label'] }}
                                                </span>
                                            </div>

                                            <p class="mt-1.5 text-xs leading-relaxed text-landing-body">
                                                {{ $branch['alamat'] }}
                                            </p>

                                            <div class="mt-2.5 flex items-center gap-1.5 text-xs text-landing-body">
                                                <svg class="size-3.5 shrink-0 text-landing-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                                                </svg>
                                                <span>{{ $branch['jam_operasional_label'] }}</span>
                                            </div>

                                            <div class="mt-3.5 flex items-center justify-between gap-2 border-t border-landing-haze pt-3">
                                                <span class="text-[11px] font-medium text-landing-muted">Fokuskan di peta</span>
                                                <button
                                                    type="button"
                                                    onclick="event.stopPropagation(); focusBranchMarker({{ (float) $branch['latitude'] }}, {{ (float) $branch['longitude'] }}); openBranchDetailModal({{ $branch['id'] }});"
                                                    data-test="branch-detail-button-{{ $branch['id'] }}"
                                                    class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-landing-badge px-3 py-1 text-xs font-semibold text-landing-primary transition hover:bg-landing-primary hover:text-white"
                                                >
                                                    <span>Lihat Detail</span>
                                                    <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="py-8 text-center text-sm text-muted">
                                            {{ __('Belum ada cabang yang aktif.') }}
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        {{-- FOOTER DEEP TEAL PREMIUM --}}
        <footer class="footer-deep-teal relative overflow-hidden pb-[calc(5rem+env(safe-area-inset-bottom))] text-sm text-white/80 md:pb-0">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="flex flex-col items-center justify-between gap-8 sm:flex-row">
                    <div class="flex items-center gap-3 rounded-2xl bg-white/95 px-4 py-2 shadow-lg">
                        <x-app-logo />
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-6 text-xs font-medium">
                        <a href="#hero" class="text-white/85 transition hover:text-primary-soft">{{ __('Beranda') }}</a>
                        <a href="#harga" class="text-white/85 transition hover:text-primary-soft">{{ __('Layanan & Harga') }}</a>
                        <a href="#cara-pesan" class="text-white/85 transition hover:text-primary-soft">{{ __('Cara Pesan') }}</a>
                        <a href="#lokasi-cabang" class="text-white/85 transition hover:text-primary-soft">{{ __('Lokasi Cabang') }}</a>
                        <a href="{{ route('login') }}" class="rounded-full border border-white/25 bg-white/10 px-4 py-1.5 font-semibold text-white transition hover:bg-white/20">{{ __('Portal Masuk Staf') }}</a>
                    </div>
                </div>

                <div class="mt-10 border-t border-white/15 pt-6 text-center text-xs text-white/65">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'Auflow') }} — CV. Aufa. Digitalisasi Distribusi Air Minum Galon. Seluruh hak cipta dilindungi.</p>
                </div>
            </div>
        </footer>

        {{-- Bottom Navigation khusus tampilan HP pelanggan --}}
        <x-customer-mobile-bottom-nav />

        {{-- Modal Detail Cabang — diletakkan langsung di bawah <body> agar tidak terkurung transform/stacking context section --}}
        <div
            id="branch-detail-modal"
            class="fixed inset-0 z-[9999] hidden items-center justify-center p-5"
            role="dialog"
            aria-modal="true"
            aria-labelledby="branch-modal-title"
        >
            {{-- Backdrop blur terpisah di belakang kartu agar konten modal tidak ikut blur --}}
            <div
                class="fixed inset-0 bg-landing-deep/45 backdrop-blur-[3px] transition-opacity"
                onclick="closeBranchDetailModal()"
                aria-hidden="true"
            ></div>

            <div class="relative z-10 w-full max-w-md max-h-[calc(100dvh-40px)] overflow-y-auto rounded-[24px] border border-landing-line bg-white p-5 shadow-2xl sm:p-7">
                {{-- 1. Nama cabang, 2. Alamat lengkap, 3. Status operasional --}}
                <div class="flex items-start justify-between gap-4 border-b border-landing-haze pb-4">
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold tracking-[0.12em] text-landing-primary uppercase">Depot Resmi CV. Aufa</span>
                        <h3 id="branch-modal-title" class="mt-1 text-xl font-bold tracking-tight text-landing-heading"></h3>
                        <p id="branch-modal-address" class="mt-1 text-sm leading-relaxed text-landing-body"></p>
                        <div class="mt-3">
                            <span
                                id="branch-modal-status"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            ></span>
                        </div>
                    </div>

                    <button
                        type="button"
                        onclick="closeBranchDetailModal()"
                        aria-label="Tutup detail cabang"
                        class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-landing-line bg-white text-landing-body transition hover:border-landing-primary hover:bg-landing-wash hover:text-landing-primary"
                    >
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    {{-- 4. Nomor WhatsApp Cabang --}}
                    <div class="rounded-2xl border border-landing-line bg-landing-frost p-4">
                        <div class="flex items-center gap-2 text-[11px] font-bold tracking-[0.1em] text-landing-heading uppercase">
                            <svg class="size-4 text-green-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.87 9.87 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.14h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.41a8.18 8.18 0 012.41 5.82c0 4.54-3.7 8.24-8.23 8.24zm4.52-6.17c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.16.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.04-.38-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.57.12.17 1.75 2.67 4.24 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.15-1.18-.06-.1-.23-.17-.48-.29z" />
                            </svg>
                            <span>Nomor WhatsApp Cabang</span>
                        </div>
                        <div id="branch-modal-phone" class="mt-1.5 text-sm font-semibold text-landing-heading"></div>
                        <div id="branch-modal-wa-links" class="mt-2.5 flex flex-wrap gap-2"></div>
                    </div>

                    {{-- 5. Jam Operasional Setiap Hari (ringkas) --}}
                    <div class="rounded-2xl border border-landing-line bg-landing-frost p-4">
                        <div class="flex items-center gap-2 text-[11px] font-bold tracking-[0.1em] text-landing-heading uppercase">
                            <svg class="size-4 text-landing-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
                            </svg>
                            <span>Jam Operasional</span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-3">
                            <span class="text-sm font-medium text-landing-body">Setiap Hari</span>
                            <span id="branch-modal-hours-text" class="text-sm font-bold text-landing-heading"></span>
                        </div>
                    </div>

                    {{-- 6. Tombol Utama Full-Width: Hubungi Cabang --}}
                    <a
                        id="branch-modal-wa-primary"
                        href="#"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-landing-primary px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-landing-primary-strong"
                    >
                        <svg class="size-4.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.87 9.87 0 004.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0012.04 2zm0 18.14h-.01a8.2 8.2 0 01-4.18-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.2 8.2 0 01-1.26-4.38c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.27.86 5.82 2.41a8.18 8.18 0 012.41 5.82c0 4.54-3.7 8.24-8.23 8.24zm4.52-6.17c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.12-.16.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.04-.38-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.57.12.17 1.75 2.67 4.24 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.15-1.18-.06-.1-.23-.17-.48-.29z" />
                        </svg>
                        <span>Hubungi Cabang</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Leaflet JS --}}
        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>

        <script>
            let auflowMap = null;
            let auflowBranches = [];
            const branchMarkers = {};

            document.addEventListener('DOMContentLoaded', function () {
                const mapEl = document.getElementById('branch-map');
                if (!mapEl) {
                    return;
                }

                try {
                    auflowBranches = JSON.parse(mapEl.getAttribute('data-branches') || '[]');
                } catch (e) {
                    console.error('Gagal membaca data cabang:', e);
                }

                if (typeof L === 'undefined') {
                    return;
                }

                // Default pusat Kota Padang
                const defaultCenter = [-0.9471, 100.4172];
                auflowMap = L.map('branch-map', {
                    scrollWheelZoom: false,
                }).setView(defaultCenter, 12);

                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
                }).addTo(auflowMap);

                if (auflowBranches.length > 0) {
                    const boundsGroup = [];

                    auflowBranches.forEach(function (branch) {
                        const lat = parseFloat(branch.latitude);
                        const lng = parseFloat(branch.longitude);

                        if (!isNaN(lat) && !isNaN(lng)) {
                            const marker = L.marker([lat, lng]).addTo(auflowMap);

                            // Semua teks diisi lewat textContent agar data cabang aman dari XSS.
                            const popupContent = document.createElement('div');
                            popupContent.className = 'p-1 font-sans min-w-[210px]';

                            const popupHeader = document.createElement('div');
                            popupHeader.className = 'flex items-center justify-between gap-2';

                            const popupLabel = document.createElement('span');
                            popupLabel.className = 'text-[10px] font-bold text-landing-primary uppercase tracking-wider';
                            popupLabel.textContent = 'Depot CV. Aufa';

                            const popupStatus = document.createElement('span');
                            popupStatus.className = 'rounded-full px-2 py-0.5 text-[10px] font-semibold ' + (
                                branch.is_buka === true
                                    ? 'bg-success-soft text-success'
                                    : (branch.is_buka === false ? 'bg-danger-soft text-danger' : 'bg-surface-low text-landing-body')
                            );
                            popupStatus.textContent = branch.status_label ?? 'Belum tersedia';
                            popupHeader.append(popupLabel, popupStatus);

                            const popupName = document.createElement('div');
                            popupName.className = 'text-sm font-bold text-landing-heading mt-1';
                            popupName.textContent = branch.nama ?? '';

                            const popupAddress = document.createElement('div');
                            popupAddress.className = 'text-xs text-landing-body mt-0.5 leading-snug';
                            popupAddress.textContent = branch.alamat ?? '';

                            const popupMeta = document.createElement('div');
                            popupMeta.className = 'mt-2 space-y-0.5 border-t border-line pt-1.5 text-[11px] text-landing-body';

                            const popupHours = document.createElement('div');
                            popupHours.textContent = 'Jam: ' + (branch.jam_operasional_label ?? 'Belum tersedia');

                            const popupPhone = document.createElement('div');
                            popupPhone.textContent = 'WA: ' + (branch.no_telepon_label ?? 'Belum tersedia');
                            popupMeta.append(popupHours, popupPhone);

                            const popupBtn = document.createElement('button');
                            popupBtn.type = 'button';
                            popupBtn.className = 'mt-2 w-full cursor-pointer rounded-lg bg-landing-primary px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-landing-primary-strong';
                            popupBtn.textContent = 'Lihat Detail';
                            popupBtn.addEventListener('click', function () {
                                openBranchDetailModal(branch.id);
                            });

                            popupContent.append(popupHeader, popupName, popupAddress, popupMeta, popupBtn);

                            marker.bindPopup(popupContent);
                            const key = `${lat.toFixed(5)}_${lng.toFixed(5)}`;
                            branchMarkers[key] = marker;
                            boundsGroup.push([lat, lng]);
                        }
                    });

                    if (boundsGroup.length > 0) {
                        auflowMap.fitBounds(boundsGroup, {
                            padding: [50, 50],
                            maxZoom: 15
                        });
                    }
                }
            });

            function focusBranchMarker(lat, lng) {
                if (!auflowMap) return;

                const latNum = parseFloat(lat);
                const lngNum = parseFloat(lng);
                if (isNaN(latNum) || isNaN(lngNum)) return;

                auflowMap.flyTo([latNum, lngNum], 15, {
                    animate: true,
                    duration: 1.0
                });

                const key = `${latNum.toFixed(5)}_${lngNum.toFixed(5)}`;
                if (branchMarkers[key]) {
                    branchMarkers[key].openPopup();
                }

                const mapSection = document.getElementById('lokasi-cabang');
                if (mapSection) {
                    mapSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }

            function openBranchDetailModal(branchId) {
                const branch = auflowBranches.find(function (item) {
                    return Number(item.id) === Number(branchId);
                });
                const modal = document.getElementById('branch-detail-modal');
                if (!branch || !modal) return;

                document.getElementById('branch-modal-title').textContent = branch.nama ?? '';
                document.getElementById('branch-modal-address').textContent = branch.alamat ?? '';

                const statusEl = document.getElementById('branch-modal-status');
                statusEl.textContent = '';
                const statusDot = document.createElement('span');
                statusDot.className = 'size-1.5 rounded-full ' + (
                    branch.is_buka === true ? 'bg-success' : (branch.is_buka === false ? 'bg-danger' : 'bg-muted')
                );
                statusEl.className = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ' + (
                    branch.is_buka === true
                        ? 'bg-success-soft text-success border-success/20'
                        : (branch.is_buka === false ? 'bg-danger-soft text-danger border-danger/20' : 'bg-surface-low text-muted border-line')
                );
                statusEl.append(statusDot, document.createTextNode(branch.status_label ?? 'Belum tersedia'));

                document.getElementById('branch-modal-phone').textContent = branch.no_telepon_label ?? 'Belum tersedia';

                const waLinksContainer = document.getElementById('branch-modal-wa-links');
                waLinksContainer.textContent = '';
                const waLinks = Array.isArray(branch.whatsapp_links) ? branch.whatsapp_links : [];
                if (waLinks.length > 1) {
                    waLinks.forEach(function (link) {
                        const a = document.createElement('a');
                        a.href = link.url;
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        a.className = 'inline-flex items-center gap-1.5 rounded-full border border-landing-primary/25 bg-white px-3 py-1 text-[11px] font-semibold text-landing-primary transition hover:bg-landing-primary hover:text-white';
                        a.textContent = 'WhatsApp ' + link.nomor;
                        waLinksContainer.appendChild(a);
                    });
                }

                const hoursText = document.getElementById('branch-modal-hours-text');
                hoursText.textContent = branch.jam_operasional_ringkas ?? 'Belum tersedia';

                const primaryWaBtn = document.getElementById('branch-modal-wa-primary');
                if (branch.whatsapp_url) {
                    primaryWaBtn.href = branch.whatsapp_url;
                    primaryWaBtn.classList.remove('pointer-events-none', 'opacity-50');
                    primaryWaBtn.setAttribute('aria-disabled', 'false');
                } else {
                    primaryWaBtn.href = '#';
                    primaryWaBtn.classList.add('pointer-events-none', 'opacity-50');
                    primaryWaBtn.setAttribute('aria-disabled', 'true');
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }

            function closeBranchDetailModal() {
                const modal = document.getElementById('branch-detail-modal');
                if (!modal) return;

                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeBranchDetailModal();
                }
            });

            // Animasi scroll-reveal ringan untuk section di bawah hero
            (function () {
                const revealEls = document.querySelectorAll('.scroll-reveal');
                if (revealEls.length === 0) return;

                if (!('IntersectionObserver' in window)) {
                    revealEls.forEach(function (el) { el.classList.add('is-visible'); });
                    return;
                }

                const revealObserver = new IntersectionObserver(function (entries, observer) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.02, rootMargin: '0px 0px 40px 0px' });

                revealEls.forEach(function (el) {
                    const rect = el.getBoundingClientRect();
                    if (rect.top < window.innerHeight + 60) {
                        el.classList.add('is-visible');
                    } else {
                        revealObserver.observe(el);
                    }
                });
            })();

            // Parallax ringan pada 3D water orbs & frame hero serta efek magnetik lembut pada tombol CTA
            (function () {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                if (!window.matchMedia('(hover: hover)').matches) return;

                const hero = document.getElementById('hero');
                const parallaxEls = document.querySelectorAll('[data-parallax]');
                if (hero && parallaxEls.length > 0) {
                    let rafId = null;
                    hero.addEventListener('pointermove', function (e) {
                        const rect = hero.getBoundingClientRect();
                        const x = (e.clientX - rect.left) / rect.width - 0.5;
                        const y = (e.clientY - rect.top) / rect.height - 0.5;
                        if (rafId) cancelAnimationFrame(rafId);
                        rafId = requestAnimationFrame(function () {
                            parallaxEls.forEach(function (el) {
                                const strength = parseFloat(el.getAttribute('data-parallax') || '0');
                                el.style.transform = `translate3d(${(x * strength).toFixed(1)}px, ${(y * strength).toFixed(1)}px, 0)`;
                            });
                        });
                    }, { passive: true });
                    hero.addEventListener('pointerleave', function () {
                        parallaxEls.forEach(function (el) {
                            el.style.transform = '';
                        });
                    });
                }

                document.querySelectorAll('[data-magnetic]').forEach(function (btn) {
                    btn.addEventListener('pointermove', function (e) {
                        const rect = btn.getBoundingClientRect();
                        const dx = (e.clientX - (rect.left + rect.width / 2)) * 0.14;
                        const dy = (e.clientY - (rect.top + rect.height / 2)) * 0.18;
                        btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
                    }, { passive: true });
                    btn.addEventListener('pointerleave', function () {
                        btn.style.transform = '';
                    });
                });
            })();
        </script>
    </body>
</html>
