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
            <section id="hero" class="relative -mt-20 flex min-h-[min(92vh,840px)] items-center overflow-x-clip pt-32 pb-28 sm:pt-36 sm:pb-32 lg:pt-40 lg:pb-36 scroll-mt-20">
                {{-- Background foto asli CV. Aufa (100% file asli, melarut mulus via CSS mask-image) --}}
                <div class="hero-photo-stage pointer-events-none absolute inset-x-0 top-0 -bottom-24 overflow-hidden" aria-hidden="true">
                    <div
                        class="hero-immersive-bg absolute inset-0"
                        style="background-image: url('{{ asset('images/depot-hero.jpg') }}');"
                    ></div>
                    <div class="hero-immersive-overlay absolute inset-0"></div>
                </div>

                {{-- 3D Floating Glass Water Orbs dengan animasi & parallax sangat lambat --}}
                <div class="pointer-events-none hidden lg:block absolute top-28 left-[10%] z-0" data-parallax="16" aria-hidden="true">
                    <div class="water-orb size-16 opacity-60" style="animation-delay: -1.5s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute bottom-32 right-[11%] z-0" data-parallax="-14" aria-hidden="true">
                    <div class="water-orb size-20 opacity-60" style="animation-delay: -3.2s;"></div>
                </div>
                <div class="pointer-events-none hidden md:block absolute top-40 right-[16%] z-0" data-parallax="12" aria-hidden="true">
                    <div class="water-orb size-10 opacity-55" style="animation-delay: -4.5s;"></div>
                </div>

                <div class="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                    <div class="hero-reveal inline-flex items-center gap-2 rounded-full border border-white/35 bg-white/15 px-4 py-1.5 text-xs font-semibold tracking-wider text-white uppercase shadow-sm backdrop-blur-md">
                        <span class="size-2 rounded-full bg-[#22D3EE]"></span>
                        {{ __('Depot Air Minum CV. Aufa') }}
                    </div>

                    <h1 class="hero-reveal hero-reveal-1 mx-auto mt-6 max-w-3xl text-4xl font-extrabold leading-[1.08] tracking-[-0.03em] text-white drop-shadow-[0_4px_22px_rgba(4,34,44,0.45)] sm:text-5xl lg:text-[3.75rem]">
                        Air Galon Bersih & Segar, Siap Diantar ke Rumah Anda
                    </h1>

                    <p class="hero-reveal hero-reveal-2 mx-auto mt-6 max-w-2xl text-base leading-relaxed text-white/92 drop-shadow-[0_2px_12px_rgba(4,34,44,0.4)] sm:text-lg">
                        Layanan resmi isi ulang air galon CV. Aufa di Kota Padang. Nikmati kemudahan pesan antar (COD) langsung oleh kurir depot atau ambil langsung di lokasi cabang terdekat dengan harga resmi yang transparan.
                    </p>

                    <div class="hero-reveal hero-reveal-3 mt-9 flex flex-wrap items-center justify-center gap-4">
                        <a
                            href="{{ route('pelanggan.pesan') }}"
                            data-magnetic
                            class="magnetic-btn inline-flex items-center gap-2.5 rounded-2xl bg-[#087F98] px-7 py-3.5 text-base font-semibold text-white shadow-lg shadow-[#04222C]/35 hover:bg-[#07566A] focus:outline-hidden focus:ring-2 focus:ring-white/80 focus:ring-offset-2 focus:ring-offset-[#07566A]"
                            data-test="hero-cta-pesan"
                        >
                            {{-- [US-11] Ikon keranjang belanja menggantikan ikon WhatsApp --}}
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-10H5.4M7 13l-1.4 7h12.8M7 13L5.4 5M17 13l1.4 7M9 20a1 1 0 100 2 1 1 0 000-2zm8 0a1 1 0 100 2 1 1 0 000-2z"/>
                            </svg>
                            <span>{{ __('Pesan Air Galon') }}</span>
                        </a>

                        <a
                            href="#lokasi-cabang"
                            data-magnetic
                            class="magnetic-btn inline-flex items-center gap-2 rounded-2xl border border-white/50 bg-white/16 px-6 py-3.5 text-base font-semibold text-white backdrop-blur-md hover:bg-white/28 focus:outline-hidden"
                        >
                            <svg class="size-5 text-[#CFFAFE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{{ __('Lihat Lokasi Cabang') }}</span>
                        </a>
                    </div>

                    <div class="hero-reveal hero-reveal-3 mx-auto mt-12 grid max-w-3xl grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="hero-stat-glass rounded-2xl p-4 text-left transition duration-200 hover:-translate-y-1 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Harga Walk-in') }}</div>
                            <div class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#07566A] tabular-nums">Rp{{ number_format($hargaWalkIn, 0, ',', '.') }}</div>
                        </div>

                        <div class="hero-stat-glass rounded-2xl p-4 text-left transition duration-200 hover:-translate-y-1 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Harga COD Antar') }}</div>
                            <div class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#087F98] tabular-nums">Rp{{ number_format($hargaCod, 0, ',', '.') }}</div>
                        </div>

                        <div class="hero-stat-glass rounded-2xl p-4 text-left transition duration-200 hover:-translate-y-1 sm:text-center">
                            <div class="text-[11px] font-semibold uppercase text-muted tracking-wider">{{ __('Jangkauan') }}</div>
                            <div class="mt-1.5 text-xl font-extrabold tracking-tight text-deep">Kota Padang</div>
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
                                        <span>Pembayaran Tunai & QR Statis di Kasir</span>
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
                                <a
                                    href="{{ $whatsappUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="block w-full rounded-2xl bg-primary py-3.5 text-center text-sm font-semibold text-white shadow-lg shadow-primary/25 transition hover:bg-primary-strong hover:shadow-xl hover:shadow-primary/30"
                                    data-test="card-cta-cod"
                                >
                                    {{ __('Pesan Antar via WhatsApp') }}
                                </a>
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
                                    <a
                                        href="{{ $whatsappGalonBaruUrl ?? $whatsappUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="block w-full text-center text-xs font-semibold text-primary hover:underline py-1"
                                    >
                                        {{ __('Tanya Stok Galon via WhatsApp') }} &rarr;
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- SECTION CARA PESAN --}}
            <section id="cara-pesan" class="scroll-reveal relative py-20 sm:py-28 scroll-mt-20">
                {{-- Animasi gelembung air lembut di sisi luar konten --}}
                <div class="pointer-events-none hidden md:block absolute top-16 right-[6%] z-0" aria-hidden="true">
                    <div class="water-orb size-12 opacity-70" style="animation-delay: -0.8s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute bottom-10 left-[5%] z-0" aria-hidden="true">
                    <div class="water-orb size-18 opacity-65" style="animation-delay: -3.5s;"></div>
                </div>
                <div class="pointer-events-none hidden lg:block absolute top-1/2 right-[2%] z-0" aria-hidden="true">
                    <div class="water-orb size-9 opacity-55" style="animation-delay: -5.2s;"></div>
                </div>

                <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <div class="inline-flex items-center rounded-full border border-white/90 bg-white/75 px-4 py-1 text-xs font-semibold tracking-wider text-primary uppercase shadow-2xs backdrop-blur-md">{{ __('Alur Pemesanan') }}</div>
                        <h2 class="mt-4 text-3xl font-extrabold tracking-[-0.02em] text-deep sm:text-4xl lg:text-[2.75rem]">
                            3 Langkah Mudah Pemesanan Air Galon
                        </h2>
                        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-muted">
                            Proses pemesanan praktis dan transparan untuk pelanggan di seluruh area Kota Padang.
                        </p>
                    </div>

                    <div class="relative mt-14 grid gap-10 md:grid-cols-3 max-w-6xl mx-auto">
                        <div class="pointer-events-none hidden md:block absolute top-10 left-[12%] right-[12%] h-px bg-gradient-to-r from-transparent via-primary/30 to-transparent" aria-hidden="true"></div>

                        {{-- Langkah 1 --}}
                        <div class="group relative pt-2 transition duration-300 hover:-translate-y-1">
                            <div class="flex items-center gap-4">
                                <div class="relative z-10 flex size-14 shrink-0 items-center justify-center rounded-2xl border border-white/90 bg-white/85 text-xl font-extrabold text-primary shadow-lg shadow-primary/15 backdrop-blur-md transition group-hover:bg-primary group-hover:text-white">
                                    1
                                </div>
                                <span class="h-px flex-1 bg-primary/15 md:hidden"></span>
                                <span class="text-5xl font-black tracking-tighter text-primary/12 select-none">01</span>
                            </div>
                            <h3 class="mt-6 text-xl font-bold text-deep">Pilih Cabang Terdekat</h3>
                            <p class="mt-2.5 text-sm leading-relaxed text-muted">
                                Temukan lokasi depot CV. Aufa yang paling dekat dengan wilayah Anda melalui peta interaktif cabang di bawah ini.
                            </p>
                        </div>

                        {{-- Langkah 2 --}}
                        <div class="group relative pt-2 transition duration-300 hover:-translate-y-1">
                            <div class="flex items-center gap-4">
                                <div class="relative z-10 flex size-14 shrink-0 items-center justify-center rounded-2xl border border-white/90 bg-white/85 text-xl font-extrabold text-primary shadow-lg shadow-primary/15 backdrop-blur-md transition group-hover:bg-primary group-hover:text-white">
                                    2
                                </div>
                                <span class="h-px flex-1 bg-primary/15 md:hidden"></span>
                                <span class="text-5xl font-black tracking-tighter text-primary/12 select-none">02</span>
                            </div>
                            <h3 class="mt-6 text-xl font-bold text-deep">Hubungi via WhatsApp</h3>
                            <p class="mt-2.5 text-sm leading-relaxed text-muted">
                                Kirim pesan pemesanan ke admin WhatsApp kami. Sebutkan nama, alamat pengantaran, dan jumlah galon yang ingin dipesan.
                            </p>
                        </div>

                        {{-- Langkah 3 --}}
                        <div class="group relative pt-2 transition duration-300 hover:-translate-y-1">
                            <div class="flex items-center gap-4">
                                <div class="relative z-10 flex size-14 shrink-0 items-center justify-center rounded-2xl border border-white/90 bg-white/85 text-xl font-extrabold text-primary shadow-lg shadow-primary/15 backdrop-blur-md transition group-hover:bg-primary group-hover:text-white">
                                    3
                                </div>
                                <span class="h-px flex-1 bg-primary/15 md:hidden"></span>
                                <span class="text-5xl font-black tracking-tighter text-primary/12 select-none">03</span>
                            </div>
                            <h3 class="mt-6 text-xl font-bold text-deep">Antar & Bayar di Tempat</h3>
                            <p class="mt-2.5 text-sm leading-relaxed text-muted">
                                Kurir depot mengantarkan air galon ke alamat Anda. Lakukan pembayaran saat pesanan tiba menggunakan uang tunai atau QR statis.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- SECTION PETA LOKASI CABANG --}}
            <section id="lokasi-cabang" class="scroll-reveal relative py-20 sm:py-28 scroll-mt-20">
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
                        <h2 class="mt-4 text-3xl font-extrabold tracking-[-0.02em] text-deep sm:text-4xl lg:text-[2.75rem]">
                            Lokasi Depot Cabang di Kota Padang
                        </h2>
                        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-muted">
                            Kunjungi langsung atau temukan depot terdekat yang siap melayani pengantaran air galon ke wilayah tempat tinggal Anda.
                        </p>
                    </div>

                    <div class="mt-14 grid gap-8 lg:grid-cols-12 items-start">
                        {{-- Kontainer Peta Leaflet --}}
                        <div class="lg:col-span-8">
                            <div class="glass-card relative z-0 isolate overflow-hidden rounded-[2rem] p-3">
                                <div class="relative overflow-hidden rounded-[1.4rem] bg-surface-low">
                                    <div
                                        id="branch-map"
                                        class="relative z-0 h-[480px] w-full"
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
                        <div class="lg:col-span-4">
                            <div class="glass-card rounded-[2rem] p-6">
                                <div class="flex items-center justify-between border-b border-primary-soft/80 pb-4">
                                    <div class="font-bold text-deep">Daftar Depot Cabang</div>
                                    <span class="rounded-full bg-primary-soft px-3 py-0.5 text-xs font-semibold text-primary" data-test="branch-count">
                                        {{ $branches->count() }} Cabang
                                    </span>
                                </div>

                                <div class="mt-4 space-y-3 max-h-[420px] overflow-y-auto pr-1">
                                    @forelse($branches as $branch)
                                        <div
                                            class="group cursor-pointer rounded-2xl border border-white/85 bg-white/80 p-4 shadow-2xs backdrop-blur-sm transition duration-200 hover:-translate-y-0.5 hover:border-primary/60 hover:bg-white"
                                            onclick="focusBranchMarker({{ (float) $branch->latitude }}, {{ (float) $branch->longitude }}, '{{ addslashes($branch->nama) }}')"
                                            data-test="branch-card-{{ $branch->id }}"
                                        >
                                            <div class="flex items-start justify-between">
                                                <h4 class="font-semibold text-deep group-hover:text-primary text-sm">
                                                    {{ $branch->nama }}
                                                </h4>
                                                <span class="size-2 rounded-full bg-success shrink-0 mt-1.5" title="Cabang Aktif"></span>
                                            </div>
                                            <p class="mt-1.5 text-xs text-muted leading-relaxed">
                                                {{ $branch->alamat }}
                                            </p>
                                            <div class="mt-3 flex items-center gap-1 text-xs font-semibold text-primary">
                                                <span>Fokuskan di Peta</span>
                                                <svg class="size-3 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                </svg>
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
        <footer class="footer-deep-teal relative overflow-hidden pb-20 text-sm text-white/80 md:pb-0">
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

        {{-- Leaflet JS --}}
        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>

        <script>
            let auflowMap = null;
            const branchMarkers = {};

            document.addEventListener('DOMContentLoaded', function () {
                const mapEl = document.getElementById('branch-map');
                if (!mapEl || typeof L === 'undefined') {
                    return;
                }

                let branches = [];
                try {
                    branches = JSON.parse(mapEl.getAttribute('data-branches') || '[]');
                } catch (e) {
                    console.error('Gagal membaca data cabang:', e);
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

                if (branches.length > 0) {
                    const boundsGroup = [];

                    branches.forEach(function (branch) {
                        const lat = parseFloat(branch.latitude);
                        const lng = parseFloat(branch.longitude);

                        if (!isNaN(lat) && !isNaN(lng)) {
                            const marker = L.marker([lat, lng]).addTo(auflowMap);

                            // Nama & alamat diisi lewat textContent agar input data cabang tidak pernah dirender sebagai HTML.
                            const popupContent = document.createElement('div');
                            popupContent.className = 'p-1 font-sans';

                            const popupLabel = document.createElement('div');
                            popupLabel.className = 'text-[11px] font-semibold text-primary uppercase tracking-wider';
                            popupLabel.textContent = 'Depot CV. Aufa';

                            const popupName = document.createElement('div');
                            popupName.className = 'text-sm font-bold text-ink mt-0.5';
                            popupName.textContent = branch.nama ?? '';

                            const popupAddress = document.createElement('div');
                            popupAddress.className = 'text-xs text-muted mt-1 leading-snug';
                            popupAddress.textContent = branch.alamat ?? '';

                            popupContent.append(popupLabel, popupName, popupAddress);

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

            function focusBranchMarker(lat, lng, name) {
                if (!auflowMap) return;

                const latNum = parseFloat(lat);
                const lngNum = parseFloat(lng);
                if (isNaN(latNum) || isNaN(lngNum)) return;

                auflowMap.flyTo([latNum, lngNum], 15, {
                    animate: true,
                    duration: 1.2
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
